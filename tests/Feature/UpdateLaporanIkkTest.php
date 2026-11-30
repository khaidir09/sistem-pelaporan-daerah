<?php

use App\Models\Agency;
use App\Models\IkkMaster;
use App\Models\IkkReport;
use App\Models\Matter;
use App\Models\ReportHistory;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

/*
 * Berkas laporan IKK disimpan dengan nama deterministik, sehingga data dukung pengganti
 * biasanya menimpa berkas dengan nama yang sama. Tes di sini memastikan penggantian itu
 * benar-benar terlihat: isi berkas berganti dan file_url (yang memakai updated_at sebagai
 * penanda versi) ikut berubah, termasuk ketika tidak ada data lain yang berubah.
 */

beforeEach(function () {
    $this->publicPath = sys_get_temp_dir() . '/ikk-update-test-' . uniqid();
    File::ensureDirectoryExists($this->publicPath . '/upload/laporan');
    app()->usePublicPath($this->publicPath);

    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->user = userWithRole('User', $this->agency);

    $matter = Matter::create([
        'name'        => 'Pendidikan',
        'category'    => 'Pilihan',
        'kode_urusan' => '01',
        'category_id' => 1,
    ]);

    $this->item = IkkMaster::create([
        'matter_id'          => $matter->id,
        'urutan'             => 3,
        'ikk_outcome'        => 'Angka partisipasi sekolah',
        'definisi_pembilang' => 'Jumlah siswa',
        'definisi_penyebut'  => 'Jumlah penduduk usia sekolah',
        'calculation_type'   => 'formula',
    ]);

    $this->fileName = '1.01.3_dinas-pendidikan-dan-kebudayaan_' . date('Y') . '.pdf';
});

afterEach(function () {
    File::deleteDirectory($this->publicPath);
});

function laporanIkkUntukUpdate(int $ikkMasterId, int $userId, ?string $file, string $status = 'Dikirim', string $period = 'annual'): IkkReport
{
    return IkkReport::create([
        'ikk_master_id'    => $ikkMasterId,
        'user_id'          => $userId,
        'ikk_output'       => 'Penjelasan capaian',
        'year'             => (int) date('Y'),
        'period'           => $period,
        'nilai_pembilang'  => 10,
        'nilai_penyebut'   => 20,
        'capaian'          => 50,
        'capaian_evaluasi' => 0,
        'file'             => $file,
        'status'           => $status,
    ]);
}

function dataUpdateIkk(array $override = []): array
{
    return array_merge([
        'ikk_output'      => 'Penjelasan capaian',
        'nilai_pembilang' => 10,
        'nilai_penyebut'  => 20,
    ], $override);
}

function berkasLaporan(string $name): string
{
    return public_path('upload/laporan/' . $name);
}

test('mengganti data dukung tanpa mengubah data lain tetap memperbarui berkas dan url', function () {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, $this->fileName, 'Dikirim Ulang');
    file_put_contents(berkasLaporan($this->fileName), 'isi lama');
    $report->updated_at = now()->subDay();
    $report->saveQuietly();
    $urlLama = $report->fresh()->file_url;

    $this->actingAs($this->user)
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk([
            'file' => UploadedFile::fake()->createWithContent('baru.pdf', 'isi baru'),
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('laporan.index'));

    $report->refresh();

    expect($report->file)->toBe($this->fileName)
        ->and(file_get_contents(berkasLaporan($this->fileName)))->toBe('isi baru')
        ->and($report->file_url)->not->toBe($urlLama);
});

test('berkas lama dihapus bila nama berkas pengganti berbeda', function () {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, 'lama.pdf');
    file_put_contents(berkasLaporan('lama.pdf'), 'isi lama');

    $this->actingAs($this->user)
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk([
            'file' => UploadedFile::fake()->createWithContent('baru.pdf', 'isi baru'),
        ]))
        ->assertSessionHasNoErrors();

    expect($report->fresh()->file)->toBe($this->fileName)
        ->and(file_exists(berkasLaporan('lama.pdf')))->toBeFalse()
        ->and(file_get_contents(berkasLaporan($this->fileName)))->toBe('isi baru');
});

test('memperbarui tanpa berkas mempertahankan data dukung lama', function () {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, $this->fileName);
    file_put_contents(berkasLaporan($this->fileName), 'isi lama');

    $this->actingAs($this->user)
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk(['nilai_pembilang' => 15]))
        ->assertSessionHasNoErrors();

    $report->refresh();

    expect($report->file)->toBe($this->fileName)
        ->and(file_get_contents(berkasLaporan($this->fileName)))->toBe('isi lama')
        ->and($report->capaian)->toBe(75.0)
        ->and($report->status)->toBe('Dikirim Ulang');
});

test('riwayat dikirim ulang mencatat berkas pengganti', function () {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, 'lama.pdf');

    $this->actingAs($this->user)
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk([
            'file' => UploadedFile::fake()->createWithContent('baru.pdf', 'isi baru'),
        ]));

    $history = ReportHistory::where('ikk_report_id', $report->id)->sole();
    $snapshot = json_decode($history->data_snapshot, true);

    expect($history->status)->toBe('Dikirim Ulang')
        ->and($snapshot['file'])->toBe($this->fileName);
});

test('super admin dapat memperbarui laporan skpd', function () {
    $admin = userWithRole('Super Admin');
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, null);

    $this->actingAs($admin)
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk([
            'file' => UploadedFile::fake()->createWithContent('baru.pdf', 'isi baru'),
        ]))
        ->assertSessionHasNoErrors();

    expect($report->fresh()->file)->toBe($this->fileName);
});

test('data dukung laporan triwulan disimpan dengan akhiran periode dan ekstensi huruf kecil', function () {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, null, 'Dikirim', 'TW1');

    $this->actingAs($this->user)
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk([
            'file' => UploadedFile::fake()->createWithContent('BUKTI.PDF', 'isi baru'),
        ]))
        ->assertSessionHasNoErrors();

    $expected = '1.01.3_dinas-pendidikan-dan-kebudayaan_' . date('Y') . '_tw1.pdf';

    expect($report->fresh()->file)->toBe($expected)
        ->and(file_get_contents(berkasLaporan($expected)))->toBe('isi baru');
});

test('pembaruan ditolak saat laporan dikunci dan data dukung lama dipertahankan', function () {
    SystemSetting::create(['key' => 'report_lock_status', 'value' => 'Locked']);
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, $this->fileName);
    file_put_contents(berkasLaporan($this->fileName), 'isi lama');

    $this->actingAs($this->user)
        ->from('/laporan/ikk')
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk([
            'file' => UploadedFile::fake()->createWithContent('baru.pdf', 'isi baru'),
        ]))
        ->assertRedirect('/laporan/ikk');

    expect($report->fresh()->status)->toBe('Dikirim')
        ->and(file_get_contents(berkasLaporan($this->fileName)))->toBe('isi lama');
});

test('super admin melihat periode milik skpd pemilik saat membuka edit laporan triwulan', function () {
    SystemSetting::create(['key' => 'report_scheme_' . date('Y'), 'value' => 'quarterly']);
    $tw1 = laporanIkkUntukUpdate($this->item->id, $this->user->id, null, 'Dikirim', 'TW1');
    laporanIkkUntukUpdate($this->item->id, $this->user->id, null, 'Dikirim', 'TW2');

    $this->actingAs(userWithRole('Super Admin'))
        ->get('/laporan/edit/ikk/' . $tw1->id)
        ->assertOk()
        ->assertViewHas('existingReports', fn ($reports) => $reports->keys()->sort()->values()->all() === ['TW1', 'TW2']);
});

test('super admin dapat menghapus laporan skpd beserta berkasnya', function () {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, $this->fileName);
    file_put_contents(berkasLaporan($this->fileName), 'isi lama');

    $this->actingAs(userWithRole('Super Admin'))
        ->from('/laporan/ikk')
        ->get('/laporan/ikk/delete/' . $report->id)
        ->assertRedirect('/laporan/ikk');

    expect(IkkReport::withTrashed()->find($report->id))->toBeNull()
        ->and(file_exists(berkasLaporan($this->fileName)))->toBeFalse();
});

dataset('bukan pemilik', [
    'skpd lain' => fn () => userWithRole('User', Agency::create(['name' => 'Dinas Kesehatan'])),
    'apip'      => fn () => userWithRole('APIP'),
]);

test('bukan pemilik tidak dapat membuka form edit', function (Closure $pengguna) {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, null);

    $this->actingAs($pengguna())
        ->get('/laporan/edit/ikk/' . $report->id)
        ->assertForbidden();
})->with('bukan pemilik');

test('bukan pemilik tidak dapat memperbarui laporan', function (Closure $pengguna) {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, $this->fileName);
    file_put_contents(berkasLaporan($this->fileName), 'isi lama');

    $this->actingAs($pengguna())
        ->post('/laporan/ikk/update/' . $report->id, dataUpdateIkk([
            'file' => UploadedFile::fake()->createWithContent('baru.pdf', 'isi baru'),
        ]))
        ->assertForbidden();

    expect($report->fresh()->status)->toBe('Dikirim')
        ->and(file_get_contents(berkasLaporan($this->fileName)))->toBe('isi lama');
})->with('bukan pemilik');

test('bukan pemilik tidak dapat menghapus laporan', function (Closure $pengguna) {
    $report = laporanIkkUntukUpdate($this->item->id, $this->user->id, null);

    $this->actingAs($pengguna())
        ->get('/laporan/ikk/delete/' . $report->id)
        ->assertForbidden();

    expect(IkkReport::find($report->id))->not->toBeNull();
})->with('bukan pemilik');

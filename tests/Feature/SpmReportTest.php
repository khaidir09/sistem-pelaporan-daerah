<?php

use App\Models\Agency;
use App\Models\SpmMaster;
use App\Models\SpmReport;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->user = userWithRole('User', $this->agency);
    $this->master = SpmMaster::create([
        'agency_id' => $this->agency->id,
        'jenis_pelayanan' => 'Pendidikan Dasar',
        'urutan' => 1,
        'nama_indikator' => 'Jumlah warga negara usia 7-15 tahun yang berpartisipasi dalam pendidikan dasar',
    ]);
});

function storeSpm(array $override = []): array
{
    return array_merge([
        'spm_master_id' => test()->master->id,
        'period' => 'TW1',
        'target' => 1000,
        'capaian' => 850,
        'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ], $override);
}

test('skpd dapat menyimpan capaian dan persentase dihitung otomatis', function () {
    $this->actingAs($this->user)
        ->post('/spm/store', storeSpm())
        ->assertRedirect(route('spm.index'));

    $report = SpmReport::first();

    expect($report->period)->toBe('TW1')
        ->and($report->agency_id)->toBe($this->agency->id)
        ->and(round($report->persentase, 2))->toBe(85.0);

    Storage::disk('local')->assertExists($report->file);
    expect($report->file)->toStartWith('spm/');
});

test('persentase yang dikirim manual disimpan apa adanya', function () {
    $this->actingAs($this->user)->post('/spm/store', storeSpm(['persentase' => 90]));

    expect(round(SpmReport::first()->persentase, 2))->toBe(90.0);
});

test('target nol tidak menimbulkan error dan persentase menjadi nol', function () {
    $this->actingAs($this->user)->post('/spm/store', storeSpm(['target' => 0]));

    expect(round(SpmReport::first()->persentase, 2))->toBe(0.0);
});

test('periode yang sama tidak dapat diisi dua kali', function () {
    $this->actingAs($this->user)->post('/spm/store', storeSpm());
    $this->actingAs($this->user)->from('/spm')->post('/spm/store', storeSpm())->assertRedirect('/spm');

    expect(SpmReport::count())->toBe(1);
});

test('berkas selain pdf ditolak', function () {
    $this->actingAs($this->user)
        ->post('/spm/store', storeSpm([
            'file' => UploadedFile::fake()->create('bukti.docx', 100),
        ]))
        ->assertSessionHasErrors('file');

    expect(SpmReport::count())->toBe(0);
});

test('berkas melebihi batas ukuran ditolak', function () {
    $this->actingAs($this->user)
        ->post('/spm/store', storeSpm([
            'file' => UploadedFile::fake()->create('bukti.pdf', config('upload.max_size_kb') + 1, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('file');

    expect(SpmReport::count())->toBe(0);
});

test('berkas tepat sebesar batas ukuran diterima', function () {
    $this->actingAs($this->user)
        ->post('/spm/store', storeSpm([
            'file' => UploadedFile::fake()->create('bukti.pdf', config('upload.max_size_kb'), 'application/pdf'),
        ]))
        ->assertRedirect(route('spm.index'));

    Storage::disk('local')->assertExists(SpmReport::first()->file);
});

test('skpd tidak dapat mengedit data spm milik skpd lain', function () {
    $this->actingAs($this->user)->post('/spm/store', storeSpm());
    $report = SpmReport::first();

    $agencyLain = Agency::create(['name' => 'Dinas Kesehatan']);
    $userLain = userWithRole('User', $agencyLain);

    $this->actingAs($userLain)->get('/spm/edit/' . $report->id)->assertForbidden();
});

test('penyimpanan ditolak saat spm dikunci', function () {
    SystemSetting::create(['key' => 'spm_lock_status', 'value' => 'Locked']);

    $this->actingAs($this->user)->from('/spm')->post('/spm/store', storeSpm())->assertRedirect('/spm');

    expect(SpmReport::count())->toBe(0);
});

test('penyimpanan ditolak saat tahun tidak aktif', function () {
    SystemSetting::create(['key' => 'active_years', 'value' => json_encode([2020])]);

    $this->actingAs($this->user)->from('/spm')->post('/spm/store', storeSpm())->assertRedirect('/spm');

    expect(SpmReport::count())->toBe(0);
});

test('menghapus data menghapus baris dan berkasnya lalu periode dapat diisi ulang', function () {
    $this->actingAs($this->user)->post('/spm/store', storeSpm());
    $report = SpmReport::first();
    $path = $report->file;

    $this->actingAs($this->user)->from('/spm')->get('/spm/delete/' . $report->id)->assertRedirect('/spm');

    $this->assertDatabaseMissing('spm_reports', ['id' => $report->id]);
    Storage::disk('local')->assertMissing($path);

    $this->actingAs($this->user)->post('/spm/store', storeSpm());

    expect(SpmReport::count())->toBe(1);
});

test('halaman daftar, isi, dan edit capaian dapat dirender', function () {
    $this->actingAs($this->user)->get('/spm')->assertOk();
    $this->actingAs($this->user)->get('/spm/create/' . $this->master->id . '?period=TW1')->assertOk();

    $this->actingAs($this->user)->post('/spm/store', storeSpm());

    $this->actingAs($this->user)->get('/spm/edit/' . SpmReport::first()->id)->assertOk();
});

test('skpd tanpa indikator melihat pesan kosong', function () {
    $agencyLain = Agency::create(['name' => 'Dinas Kesehatan']);
    $userLain = userWithRole('User', $agencyLain);

    $this->actingAs($userLain)
        ->get('/spm')
        ->assertOk()
        ->assertSee('SKPD Anda tidak memiliki indikator SPM');
});

test('skpd tidak dapat mengisi indikator milik skpd lain', function () {
    $agencyLain = Agency::create(['name' => 'Dinas Kesehatan']);
    $userLain = userWithRole('User', $agencyLain);

    $this->actingAs($userLain)->get('/spm/create/' . $this->master->id)->assertForbidden();
    $this->actingAs($userLain)->post('/spm/store', storeSpm())->assertForbidden();
});

test('dashboard super admin menampilkan kartu kelengkapan', function () {
    $this->actingAs($this->user)->post('/spm/store', storeSpm());

    $admin = userWithRole('Super Admin');

    // Kartu LKPJ dihapus karena LKPJ tidak lagi dikumpulkan per SKPD.
    $this->actingAs($admin)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('SKPD Pengampu SPM Lengkap')
        ->assertDontSee('SKPD LKPJ Lengkap');
});

test('role apip tidak dapat mengakses halaman spm', function () {
    $apip = userWithRole('APIP');

    $this->actingAs($apip)->get('/spm')->assertForbidden();
});

test('super admin tidak dapat membuka form input spm', function () {
    $admin = userWithRole('Super Admin');

    $this->actingAs($admin)->get('/spm')->assertForbidden();
});

test('super admin dapat membuka rekap spm', function () {
    $admin = userWithRole('Super Admin');

    $this->actingAs($admin)->get('/rekap/spm')->assertOk();
});

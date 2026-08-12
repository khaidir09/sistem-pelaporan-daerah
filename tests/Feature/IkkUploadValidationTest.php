<?php

use App\Models\Agency;
use App\Models\IkkReport;
use App\Models\SystemSetting;
use Illuminate\Http\UploadedFile;

/*
 * Modul IKK hanya diuji pada jalur penolakan. Kolom ikk_masters.calculation_type,
 * ikk_masters.calculation_meta, dan ikk_reports.input_data dipakai kode tetapi tidak
 * punya migration, sehingga database uji tidak memilikinya dan jalur sukses penyimpanan
 * tidak dapat dijalankan di sini. Validasi berkas sengaja ditempatkan sebelum
 * IkkMaster::findOrFail() agar jalur penolakan tetap dapat diuji.
 */

beforeEach(function () {
    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->user = userWithRole('User', $this->agency);
});

function laporanIkk(array $override = []): array
{
    return array_merge([
        'ikk_master_id' => 1,
        'ikk_output'    => 'Penjelasan capaian',
        'period'        => 'annual',
        'file'          => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ], $override);
}

function laporanTersimpan(int $userId, string $file = 'lama.pdf'): IkkReport
{
    return IkkReport::create([
        'ikk_master_id'    => 1,
        'user_id'          => $userId,
        'ikk_output'       => 'Penjelasan lama',
        'year'             => (int) date('Y'),
        'period'           => 'annual',
        'nilai_pembilang'  => 10,
        'nilai_penyebut'   => 20,
        'capaian'          => 50,
        'capaian_evaluasi' => 0,
        'file'             => $file,
        'status'           => 'Dikirim',
    ]);
}

test('laporan ikk tanpa berkas ditolak', function () {
    $this->actingAs($this->user)
        ->post('/laporan/ikk/store', laporanIkk(['file' => null]))
        ->assertSessionHasErrors('file');

    expect(IkkReport::count())->toBe(0);
});

test('berkas selain pdf ditolak pada laporan ikk', function () {
    $this->actingAs($this->user)
        ->post('/laporan/ikk/store', laporanIkk([
            'file' => UploadedFile::fake()->create('bukti.docx', 100),
        ]))
        ->assertSessionHasErrors('file');

    expect(IkkReport::count())->toBe(0);
});

test('berkas melebihi batas ditolak pada laporan ikk', function () {
    $this->actingAs($this->user)
        ->post('/laporan/ikk/store', laporanIkk([
            'file' => UploadedFile::fake()->create('bukti.pdf', config('upload.max_size_kb') + 1, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('file');

    expect(IkkReport::count())->toBe(0);
});

test('berkas tepat sebesar batas lolos validasi berkas', function () {
    // Batas bersifat inklusif. Permintaan berlanjut sampai IkkMaster::findOrFail()
    // dan berhenti dengan 404 karena master tidak dibuat di sini — yang penting
    // tidak ada error pada field berkas.
    $this->actingAs($this->user)
        ->post('/laporan/ikk/store', laporanIkk([
            'file' => UploadedFile::fake()->create('bukti.pdf', config('upload.max_size_kb'), 'application/pdf'),
        ]))
        ->assertSessionHasNoErrors()
        ->assertNotFound();
});

test('berkas melebihi batas ditolak saat memperbarui dan berkas lama dipertahankan', function () {
    $report = laporanTersimpan($this->user->id);

    $this->actingAs($this->user)
        ->post('/laporan/ikk/update/' . $report->id, laporanIkk([
            'file' => UploadedFile::fake()->create('bukti.pdf', config('upload.max_size_kb') + 1, 'application/pdf'),
        ]))
        ->assertSessionHasErrors('file');

    expect($report->fresh()->file)->toBe('lama.pdf')
        ->and($report->fresh()->status)->toBe('Dikirim');
});

test('kunci laporan diperiksa sebelum validasi berkas', function () {
    SystemSetting::create(['key' => 'report_lock_status', 'value' => 'Locked']);

    $this->actingAs($this->user)
        ->from('/laporan/ikk')
        ->post('/laporan/ikk/store', laporanIkk([
            'file' => UploadedFile::fake()->create('bukti.docx', config('upload.max_size_kb') + 1),
        ]))
        ->assertRedirect('/laporan/ikk')
        ->assertSessionHasNoErrors();

    expect(IkkReport::count())->toBe(0);
});

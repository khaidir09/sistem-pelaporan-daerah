<?php

use App\Models\Agency;
use App\Models\IkkReport;
use App\Models\ReportHistory;
use App\Models\SystemSetting;

/*
 * Penghapusan laporan IKK bersifat permanen: unique index ikk_reports_unique_period tidak
 * mengabaikan baris soft-deleted, sehingga baris terhapus yang tertinggal membuat SKPD gagal
 * mengisi ulang periode yang sama. Jalur sukses store() tidak dapat diuji di sini — lihat
 * catatan pada IkkUploadValidationTest — jadi pengisian ulang diverifikasi langsung ke model.
 */

beforeEach(function () {
    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->user = userWithRole('User', $this->agency);
});

function laporanIkkTersimpan(int $userId, ?string $file = null): IkkReport
{
    return IkkReport::create([
        'ikk_master_id'    => 1,
        'user_id'          => $userId,
        'ikk_output'       => 'Penjelasan capaian',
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

test('laporan ikk yang dihapus tidak menyisakan baris soft-delete', function () {
    $report = laporanIkkTersimpan($this->user->id);

    $this->actingAs($this->user)
        ->from('/laporan/ikk')
        ->get('/laporan/ikk/delete/' . $report->id)
        ->assertRedirect('/laporan/ikk');

    expect(IkkReport::withTrashed()->count())->toBe(0);
});

test('periode yang laporannya pernah dihapus dapat diisi ulang', function () {
    $report = laporanIkkTersimpan($this->user->id);

    $this->actingAs($this->user)->get('/laporan/ikk/delete/' . $report->id);

    $ulang = laporanIkkTersimpan($this->user->id);

    expect($ulang->exists)->toBeTrue()
        ->and(IkkReport::count())->toBe(1);
});

test('riwayat laporan ikut terhapus saat laporan dihapus', function () {
    $report = laporanIkkTersimpan($this->user->id);
    ReportHistory::create([
        'ikk_report_id' => $report->id,
        'user_id'       => $this->user->id,
        'status'        => 'Dikirim',
        'keterangan'    => null,
        'data_snapshot' => json_encode($report->toArray()),
    ]);

    $this->actingAs($this->user)->get('/laporan/ikk/delete/' . $report->id);

    expect(ReportHistory::count())->toBe(0);
});

test('berkas data dukung ikut terhapus saat laporan dihapus', function () {
    $fileName = 'uji-hapus-laporan-ikk.pdf';
    $path = public_path('upload/laporan/' . $fileName);

    if (! is_dir(dirname($path))) {
        mkdir(dirname($path), 0755, true);
    }
    file_put_contents($path, 'berkas uji');

    $report = laporanIkkTersimpan($this->user->id, $fileName);

    try {
        $this->actingAs($this->user)->get('/laporan/ikk/delete/' . $report->id);

        expect(file_exists($path))->toBeFalse();
    } finally {
        if (file_exists($path)) {
            unlink($path);
        }
    }
});

test('laporan tidak dihapus saat pengisian laporan dikunci', function () {
    SystemSetting::create(['key' => 'report_lock_status', 'value' => 'Locked']);

    $report = laporanIkkTersimpan($this->user->id);

    $this->actingAs($this->user)
        ->from('/laporan/ikk')
        ->get('/laporan/ikk/delete/' . $report->id)
        ->assertRedirect('/laporan/ikk');

    expect(IkkReport::count())->toBe(1);
});

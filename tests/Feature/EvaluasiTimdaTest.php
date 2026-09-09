<?php

use App\Models\Agency;
use App\Models\IkkReport;
use App\Models\ReportHistory;
use App\Models\SystemSetting;

beforeEach(function () {
    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->admin = userWithRole('Super Admin');
    $this->user = userWithRole('User', $this->agency);
    $this->apip = userWithRole('APIP', $this->agency);
});

function laporanUntukTimda(int $userId, array $override = []): IkkReport
{
    return IkkReport::create(array_merge([
        'ikk_master_id' => 1,
        'user_id' => $userId,
        'ikk_output' => 'Penjelasan capaian',
        'year' => (int) date('Y'),
        'period' => 'annual',
        'nilai_pembilang' => 10,
        'nilai_penyebut' => 20,
        'capaian' => 50,
        'capaian_evaluasi' => 0,
        'file' => 'bukti.pdf',
        'status' => 'Dikirim',
    ], $override));
}

function isianTimda(array $override = []): array
{
    return array_merge([
        'hasil_evaluasi_timda' => 'Data dukung belum lengkap',
        'catatan_evaluasi_timda' => 'SK penetapan tim belum dilampirkan',
    ], $override);
}

function urlTimda(IkkReport|int $report): string
{
    return '/laporan/ikk/timda/'.($report instanceof IkkReport ? $report->id : $report);
}

test('super admin dapat menyimpan hasil dan catatan evaluasi timda', function () {
    $report = laporanUntukTimda($this->user->id);

    $this->actingAs($this->admin)->post(urlTimda($report), isianTimda());

    $report->refresh();
    expect($report->hasil_evaluasi_timda)->toBe('Data dukung belum lengkap')
        ->and($report->catatan_evaluasi_timda)->toBe('SK penetapan tim belum dilampirkan');
});

test('penyimpanan evaluasi timda mengisi waktu perubahan terakhir', function () {
    $report = laporanUntukTimda($this->user->id);

    $this->actingAs($this->admin)->post(urlTimda($report), isianTimda());

    expect($report->refresh()->evaluasi_timda_updated_at)->not->toBeNull();
});

test('evaluasi timda tidak mengubah status laporan dan tidak menulis riwayat', function () {
    $report = laporanUntukTimda($this->user->id, [
        'status' => 'Disetujui',
        'reviu' => 'Disetujui',
        'keterangan' => 'Catatan APIP',
    ]);

    $this->actingAs($this->admin)->post(urlTimda($report), isianTimda());

    $report->refresh();
    expect($report->status)->toBe('Disetujui')
        ->and($report->reviu)->toBe('Disetujui')
        ->and($report->keterangan)->toBe('Catatan APIP')
        ->and(ReportHistory::count())->toBe(0);
});

test('super admin dapat mengosongkan kembali evaluasi timda', function () {
    $report = laporanUntukTimda($this->user->id, [
        'hasil_evaluasi_timda' => 'Hasil lama',
        'catatan_evaluasi_timda' => 'Catatan lama',
        'evaluasi_timda_updated_at' => now(),
    ]);

    $this->actingAs($this->admin)->post(urlTimda($report), [
        'hasil_evaluasi_timda' => '',
        'catatan_evaluasi_timda' => '   ',
    ]);

    $report->refresh();
    expect($report->hasil_evaluasi_timda)->toBeNull()
        ->and($report->catatan_evaluasi_timda)->toBeNull()
        ->and($report->evaluasi_timda_updated_at)->toBeNull();
});

test('evaluasi timda boleh diisi hanya pada salah satu kolom', function () {
    $report = laporanUntukTimda($this->user->id);

    $this->actingAs($this->admin)->post(urlTimda($report), isianTimda([
        'hasil_evaluasi_timda' => '',
    ]));

    $report->refresh();
    expect($report->hasil_evaluasi_timda)->toBeNull()
        ->and($report->catatan_evaluasi_timda)->toBe('SK penetapan tim belum dilampirkan')
        ->and($report->evaluasi_timda_updated_at)->not->toBeNull();
});

test('user skpd tidak dapat mengisi evaluasi timda', function () {
    $report = laporanUntukTimda($this->user->id);

    $this->actingAs($this->user)
        ->post(urlTimda($report), isianTimda())
        ->assertForbidden();

    expect($report->refresh()->hasil_evaluasi_timda)->toBeNull();
});

test('apip tidak dapat mengisi evaluasi timda', function () {
    $report = laporanUntukTimda($this->user->id);

    $this->actingAs($this->apip)
        ->post(urlTimda($report), isianTimda())
        ->assertForbidden();

    expect($report->refresh()->hasil_evaluasi_timda)->toBeNull();
});

test('evaluasi timda untuk laporan yang tidak ada menghasilkan 404', function () {
    $this->actingAs($this->admin)
        ->post(urlTimda(999), isianTimda())
        ->assertNotFound();

    expect(IkkReport::count())->toBe(0);
});

test('evaluasi timda tetap dapat disimpan saat laporan ikk dikunci', function () {
    SystemSetting::updateOrCreate(['key' => 'report_lock_status'], ['value' => 'Locked']);
    $report = laporanUntukTimda($this->user->id);

    $this->actingAs($this->admin)->post(urlTimda($report), isianTimda());

    expect($report->refresh()->hasil_evaluasi_timda)->toBe('Data dukung belum lengkap');
});

test('evaluasi timda melebihi 5000 karakter ditolak', function () {
    $report = laporanUntukTimda($this->user->id, ['hasil_evaluasi_timda' => 'Hasil lama']);

    $this->actingAs($this->admin)
        ->post(urlTimda($report), isianTimda(['hasil_evaluasi_timda' => str_repeat('a', 5001)]))
        ->assertSessionHasErrors('hasil_evaluasi_timda');

    expect($report->refresh()->hasil_evaluasi_timda)->toBe('Hasil lama');
});

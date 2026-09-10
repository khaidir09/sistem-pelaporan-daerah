<?php

use App\Models\Agency;
use App\Models\IkkReport;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->user = userWithRole('User', $this->agency);
    $this->apip = userWithRole('APIP', $this->agency);
});

function laporanUntukReviu(int $userId, array $override = []): IkkReport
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

function urlReviu(IkkReport $report): string
{
    return '/pengawas/laporan/ikk/update/'.$report->id;
}

test('apip menyetujui laporan mengisi waktu reviu', function () {
    $report = laporanUntukReviu($this->user->id);

    $this->actingAs($this->apip)->post(urlReviu($report), [
        'action' => 'Setuju',
        'keterangan' => null,
    ]);

    $report->refresh();
    expect($report->reviu)->toBe('Disetujui')
        ->and($report->status)->toBe('Disetujui')
        ->and($report->reviu_at)->not->toBeNull();
});

test('apip meminta perbaikan mengisi waktu reviu beserta catatannya', function () {
    $report = laporanUntukReviu($this->user->id);

    $this->actingAs($this->apip)->post(urlReviu($report), [
        'action' => 'Minta Perbaikan',
        'keterangan' => 'Data dukung belum dilampirkan',
    ]);

    $report->refresh();
    expect($report->reviu)->toBe('Revisi')
        ->and($report->status)->toBe('Revisi')
        ->and($report->keterangan)->toBe('Data dukung belum dilampirkan')
        ->and($report->reviu_at)->not->toBeNull();
});

test('reviu ulang memperbarui waktu reviu', function () {
    $report = laporanUntukReviu($this->user->id);

    Carbon::setTestNow('2026-09-11 08:00:00');
    $this->actingAs($this->apip)->post(urlReviu($report), [
        'action' => 'Minta Perbaikan',
        'keterangan' => 'Data dukung belum dilampirkan',
    ]);
    $reviuPertama = $report->refresh()->reviu_at;

    Carbon::setTestNow('2026-09-11 10:30:00');
    $this->actingAs($this->apip)->post(urlReviu($report), [
        'action' => 'Setuju',
        'keterangan' => null,
    ]);
    $reviuKedua = $report->refresh()->reviu_at;

    Carbon::setTestNow();

    expect($reviuKedua->greaterThan($reviuPertama))->toBeTrue();
});

test('laporan yang belum direviu tidak dianggap sudah direviu', function () {
    $report = laporanUntukReviu($this->user->id);

    expect($report->hasReviuApip())->toBeFalse();
});

test('laporan tanpa waktu reviu tidak dianggap sudah direviu', function () {
    $report = laporanUntukReviu($this->user->id, [
        'status' => 'Revisi',
        'reviu' => 'Revisi',
        'keterangan' => 'Catatan lama tanpa riwayat',
    ]);

    expect($report->hasReviuApip())->toBeFalse();
});

test('laporan dengan reviu dan waktu reviu dianggap sudah direviu', function () {
    $report = laporanUntukReviu($this->user->id, [
        'status' => 'Disetujui',
        'reviu' => 'Disetujui',
        'reviu_at' => now(),
    ]);

    expect($report->hasReviuApip())->toBeTrue();
});

test('catatan reviu dianggap tertinggal setelah laporan dikirim ulang', function () {
    $report = laporanUntukReviu($this->user->id, [
        'status' => 'Dikirim Ulang',
        'reviu' => 'Revisi',
        'keterangan' => 'Data dukung belum dilampirkan',
        'reviu_at' => now(),
    ]);

    expect($report->reviuTertinggal())->toBeTrue();
});

test('catatan reviu tidak dianggap tertinggal saat laporan belum dikirim ulang', function () {
    $revisi = laporanUntukReviu($this->user->id, [
        'status' => 'Revisi',
        'reviu' => 'Revisi',
        'reviu_at' => now(),
    ]);
    $disetujui = laporanUntukReviu($this->user->id, [
        'status' => 'Disetujui',
        'reviu' => 'Disetujui',
        'reviu_at' => now(),
        'period' => 'TW1',
    ]);

    expect($revisi->reviuTertinggal())->toBeFalse()
        ->and($disetujui->reviuTertinggal())->toBeFalse();
});

test('reviu apip tidak mengubah isian evaluasi timda', function () {
    $report = laporanUntukReviu($this->user->id, [
        'hasil_evaluasi_timda' => 'Data dukung belum lengkap',
        'catatan_evaluasi_timda' => 'SK penetapan tim belum dilampirkan',
        'evaluasi_timda_updated_at' => now(),
    ]);

    $this->actingAs($this->apip)->post(urlReviu($report), [
        'action' => 'Setuju',
        'keterangan' => null,
    ]);

    $report->refresh();
    expect($report->hasil_evaluasi_timda)->toBe('Data dukung belum lengkap')
        ->and($report->catatan_evaluasi_timda)->toBe('SK penetapan tim belum dilampirkan')
        ->and($report->evaluasi_timda_updated_at)->not->toBeNull();
});

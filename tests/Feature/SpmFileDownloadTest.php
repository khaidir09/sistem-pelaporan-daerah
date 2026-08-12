<?php

use App\Models\Agency;
use App\Models\SpmMaster;
use App\Models\SpmReport;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    $this->agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);
    $this->user = userWithRole('User', $this->agency);

    $master = SpmMaster::create([
        'agency_id' => $this->agency->id,
        'jenis_pelayanan' => 'Pendidikan Dasar',
        'urutan' => 1,
        'nama_indikator' => 'Jumlah warga negara usia 7-15 tahun yang berpartisipasi dalam pendidikan dasar',
    ]);

    $this->actingAs($this->user)->post('/spm/store', [
        'spm_master_id' => $master->id,
        'period' => 'TW1',
        'target' => 1000,
        'capaian' => 850,
        'file' => UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'),
    ]);

    $this->report = SpmReport::first();
});

test('berkas disimpan di disk local bukan di direktori public', function () {
    Storage::disk('local')->assertExists($this->report->file);

    expect(file_exists(public_path('upload/spm/' . basename($this->report->file))))->toBeFalse();
});

test('skpd pemilik dapat mengunduh berkasnya', function () {
    $this->actingAs($this->user)
        ->get(route('spm.file.download', $this->report->id))
        ->assertOk();
});

test('super admin dapat mengunduh berkas milik skpd mana pun', function () {
    $admin = userWithRole('Super Admin');

    $this->actingAs($admin)
        ->get(route('spm.file.download', $this->report->id))
        ->assertOk();
});

test('skpd lain tidak dapat mengunduh berkas', function () {
    $agencyLain = Agency::create(['name' => 'Dinas Kesehatan']);
    $userLain = userWithRole('User', $agencyLain);

    $this->actingAs($userLain)
        ->get(route('spm.file.download', $this->report->id))
        ->assertForbidden();
});

test('role apip tidak dapat mengunduh berkas spm', function () {
    $apip = userWithRole('APIP');

    $this->actingAs($apip)
        ->get(route('spm.file.download', $this->report->id))
        ->assertForbidden();
});

test('berkas yang hilang dari disk menghasilkan 404', function () {
    Storage::disk('local')->delete($this->report->file);

    $this->actingAs($this->user)
        ->get(route('spm.file.download', $this->report->id))
        ->assertNotFound();
});

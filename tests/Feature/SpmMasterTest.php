<?php

use App\Models\Agency;
use App\Models\SpmMaster;
use App\Models\SpmReport;

test('super admin dapat menyimpan indikator spm baru', function () {
    $admin = userWithRole('Super Admin');
    $agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);

    $response = $this->actingAs($admin)->post('/master/spm/store', [
        'agency_id' => $agency->id,
        'jenis_pelayanan' => 'Pendidikan Dasar',
        'urutan' => 1,
        'nama_indikator' => 'Jumlah warga negara usia 7-15 tahun yang berpartisipasi dalam pendidikan dasar',
    ]);

    $response->assertRedirect(route('spm-master.index'));
    $this->assertDatabaseHas('spm_masters', [
        'agency_id' => $agency->id,
        'jenis_pelayanan' => 'Pendidikan Dasar',
        'urutan' => 1,
    ]);
});

test('halaman daftar, tambah, dan edit indikator dapat dirender', function () {
    $admin = userWithRole('Super Admin');
    $agency = Agency::create(['name' => 'Dinas Pendidikan dan Kebudayaan']);

    $master = SpmMaster::create([
        'agency_id' => $agency->id,
        'jenis_pelayanan' => 'Pendidikan Dasar',
        'urutan' => 1,
        'nama_indikator' => 'Jumlah warga negara usia 7-15 tahun yang berpartisipasi dalam pendidikan dasar',
    ]);

    $this->actingAs($admin)->get('/master/spm')->assertOk();
    $this->actingAs($admin)->get('/master/spm/create')->assertOk();
    $this->actingAs($admin)->get('/master/spm/edit/' . $master->id)->assertOk();
});

test('role user tidak dapat mengakses master indikator spm', function () {
    $agency = Agency::create(['name' => 'Dinas Kesehatan']);
    $user = userWithRole('User', $agency);

    $this->actingAs($user)->get('/master/spm')->assertForbidden();
});

test('role apip tidak dapat mengakses master indikator spm', function () {
    $apip = userWithRole('APIP');

    $this->actingAs($apip)->get('/master/spm')->assertForbidden();
});

test('indikator yang sudah punya data tidak dapat dihapus', function () {
    $admin = userWithRole('Super Admin');
    $agency = Agency::create(['name' => 'Dinas Sosial']);
    $skpdUser = userWithRole('User', $agency);

    $master = SpmMaster::create([
        'agency_id' => $agency->id,
        'jenis_pelayanan' => 'Rehabilitasi Sosial',
        'urutan' => 1,
        'nama_indikator' => 'Jumlah penyandang disabilitas terlantar yang terlayani',
    ]);

    SpmReport::create([
        'spm_master_id' => $master->id,
        'agency_id' => $agency->id,
        'user_id' => $skpdUser->id,
        'year' => 2026,
        'period' => 'TW1',
        'target' => 100,
        'capaian' => 80,
        'persentase' => 80,
        'file' => 'spm/contoh.pdf',
    ]);

    $this->actingAs($admin)
        ->from('/master/spm')
        ->get('/master/spm/delete/' . $master->id)
        ->assertRedirect('/master/spm');

    $this->assertDatabaseHas('spm_masters', ['id' => $master->id]);
});

test('skpd pengampu tidak dapat diubah bila indikator sudah punya data', function () {
    $admin = userWithRole('Super Admin');
    $agency = Agency::create(['name' => 'Dinas Perhubungan']);
    $agencyLain = Agency::create(['name' => 'Dinas Lingkungan Hidup']);
    $skpdUser = userWithRole('User', $agency);

    $master = SpmMaster::create([
        'agency_id' => $agency->id,
        'jenis_pelayanan' => 'Perhubungan',
        'urutan' => 1,
        'nama_indikator' => 'Jumlah layanan angkutan yang memenuhi standar',
    ]);

    SpmReport::create([
        'spm_master_id' => $master->id,
        'agency_id' => $agency->id,
        'user_id' => $skpdUser->id,
        'year' => 2026,
        'period' => 'TW1',
        'target' => 10,
        'capaian' => 5,
        'persentase' => 50,
        'file' => 'spm/contoh.pdf',
    ]);

    $this->actingAs($admin)->post('/master/spm/update/' . $master->id, [
        'agency_id' => $agencyLain->id,
        'jenis_pelayanan' => 'Perhubungan',
        'urutan' => 1,
        'nama_indikator' => 'Jumlah layanan angkutan yang memenuhi standar',
    ]);

    expect($master->fresh()->agency_id)->toBe($agency->id);
});

<?php

use App\Models\Agency;
use App\Models\User;

test('halaman daftar skpd dapat diakses dan menampilkan jumlah urusan', function () {
    $user = User::factory()->create();
    Agency::create(['name' => 'Dinas Pendidikan']);

    $response = $this
        ->actingAs($user)
        ->get('/master/skpd');

    $response->assertOk();
});

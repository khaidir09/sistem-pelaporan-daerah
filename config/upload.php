<?php

$maxSizeKb = (int) env('UPLOAD_MAX_SIZE_KB', 51200);

return [

    /*
    |--------------------------------------------------------------------------
    | Batas Ukuran Berkas Data Dukung
    |--------------------------------------------------------------------------
    |
    | Nilai dalam kilobyte, dipakai langsung sebagai nilai rule "max:" pada
    | validasi Laravel (51200 KB = 50 MB). Nilai ini harus lebih kecil daripada
    | post_max_size PHP dan client_max_body_size nginx, agar berkas yang
    | kelebihan ditolak sebagai pesan validasi dan bukan sebagai HTTP 413.
    |
    */

    'max_size_kb' => $maxSizeKb,

    'max_size_mb' => intdiv($maxSizeKb, 1024),

    /*
    |--------------------------------------------------------------------------
    | Rule Siap Pakai
    |--------------------------------------------------------------------------
    |
    | Disusun di sini supaya modul IKK, SPM, dan LKPJ tidak menuliskan ulang
    | string rule yang sama, dan mengubah batas cukup dilakukan di satu tempat.
    |
    */

    'rules' => [
        'required' => 'required|mimes:pdf|max:' . $maxSizeKb,
        'optional' => 'nullable|mimes:pdf|max:' . $maxSizeKb,
    ],

];

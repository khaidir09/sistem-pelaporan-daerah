<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom users.agency_id sudah dipakai kode sejak lama tetapi tidak pernah punya migration,
     * sehingga database yang dibangun dari migration (mis. database test) tidak memilikinya.
     * Migration ini menutup celah itu dan sengaja tidak melakukan apa pun bila kolomnya sudah ada.
     */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'agency_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('agency_id')->nullable()->after('id');
        });
    }

    /**
     * Tidak menghapus kolom pada rollback: di environment yang sudah berjalan, kolom ini
     * berisi data pemetaan pengguna ke SKPD yang tidak dibuat oleh migration ini.
     */
    public function down(): void
    {
        //
    }
};

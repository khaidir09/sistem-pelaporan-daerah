<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Kolom-kolom ini sudah dipakai kode dan sudah ada di database produksi, tetapi
 * ditambahkan tanpa migration. Setiap kolom hanya dibuat bila belum ada, sehingga
 * migration ini tidak menyentuh database yang kolomnya sudah terpasang dan hanya
 * melengkapi database baru (termasuk database uji).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('matters', function (Blueprint $table) {
            if (! Schema::hasColumn('matters', 'kode_urusan')) {
                $table->string('kode_urusan')->nullable();
            }
            if (! Schema::hasColumn('matters', 'category_id')) {
                $table->unsignedBigInteger('category_id')->nullable();
            }
        });

        Schema::table('ikk_masters', function (Blueprint $table) {
            if (! Schema::hasColumn('ikk_masters', 'calculation_type')) {
                $table->string('calculation_type')->nullable();
            }
            if (! Schema::hasColumn('ikk_masters', 'calculation_meta')) {
                $table->text('calculation_meta')->nullable();
            }
        });

        Schema::table('ikk_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('ikk_reports', 'input_data')) {
                $table->text('input_data')->nullable();
            }
        });
    }

    /**
     * Sengaja kosong: up() tidak dapat membedakan kolom yang ia buat dari kolom yang
     * sudah ada sebelumnya, sehingga menghapusnya saat rollback berisiko membuang data
     * produksi.
     */
    public function down(): void {}
};

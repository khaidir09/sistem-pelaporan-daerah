<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    /**
     * LKPJ berubah dari dokumen per SKPD menjadi satu dokumen tingkat Pemda per tahun.
     *
     * Seluruh isi tabel adalah sisa uji coba modul lama dan dikosongkan atas persetujuan
     * eksplisit. Pengosongan harus mendahului unique(year): baris lama berbagi tahun yang
     * sama antar SKPD sehingga akan menabrak index baru.
     */
    public function up(): void
    {
        $adaBarisWarisan = DB::table('lkpj_documents')->exists();

        DB::table('lkpj_documents')->delete();

        // Berkas hanya dibersihkan bila memang ada baris yang dihapus, supaya migration ini
        // tidak menyentuh storage pada database yang dibangun dari nol (mis. database test).
        if ($adaBarisWarisan) {
            Storage::disk('local')->deleteDirectory('lkpj');
        }

        // Unique (agency_id, year) adalah satu-satunya index yang menopang foreign key
        // agency_id, sehingga MySQL menolak penghapusannya sebelum ada index pengganti.
        Schema::table('lkpj_documents', function (Blueprint $table) {
            $table->index('agency_id', 'lkpj_documents_agency_id_index');
        });

        Schema::table('lkpj_documents', function (Blueprint $table) {
            $table->dropUnique('lkpj_documents_unique_year');

            // Kolom dipertahankan meski dokumen Pemda selalu bernilai NULL: aturan proyek
            // melarang penghapusan kolom.
            $table->unsignedBigInteger('agency_id')->nullable()->change();

            $table->unique('year', 'lkpj_documents_year_unique');
        });
    }

    /**
     * Rollback hanya mengembalikan bentuk index. Data dan berkas yang dihapus pada up()
     * tidak dapat dipulihkan, dan agency_id sengaja dibiarkan nullable karena baris
     * dokumen Pemda memang bernilai NULL.
     */
    public function down(): void
    {
        Schema::table('lkpj_documents', function (Blueprint $table) {
            $table->dropUnique('lkpj_documents_year_unique');
            $table->unique(['agency_id', 'year'], 'lkpj_documents_unique_year');
            $table->dropIndex('lkpj_documents_agency_id_index');
        });
    }
};

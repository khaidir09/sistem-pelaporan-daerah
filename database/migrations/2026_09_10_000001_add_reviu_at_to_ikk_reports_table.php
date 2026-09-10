<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ikk_reports', function (Blueprint $table) {
            $table->timestamp('reviu_at')->nullable()->after('keterangan');
        });

        // Laporan yang sudah direviu sebelum kolom ini ada tidak punya catatan waktu
        // selain report_histories, sehingga waktunya diambil dari riwayat reviu terakhir.
        // Laporan yang riwayatnya sudah terhapus tetap NULL.
        DB::table('ikk_reports')
            ->whereNotNull('reviu')
            ->update([
                'reviu_at' => DB::raw(
                    '(select max(rh.created_at) from report_histories rh'
                    .' where rh.ikk_report_id = ikk_reports.id'
                    ." and rh.status in ('Disetujui', 'Revisi'))"
                ),
            ]);
    }

    public function down(): void
    {
        Schema::table('ikk_reports', function (Blueprint $table) {
            $table->dropColumn('reviu_at');
        });
    }
};

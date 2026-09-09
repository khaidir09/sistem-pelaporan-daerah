<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ikk_reports', function (Blueprint $table) {
            $table->text('hasil_evaluasi_timda')->nullable()->after('keterangan');
            $table->text('catatan_evaluasi_timda')->nullable()->after('hasil_evaluasi_timda');
            $table->timestamp('evaluasi_timda_updated_at')->nullable()->after('catatan_evaluasi_timda');
        });
    }

    public function down(): void
    {
        Schema::table('ikk_reports', function (Blueprint $table) {
            $table->dropColumn([
                'hasil_evaluasi_timda',
                'catatan_evaluasi_timda',
                'evaluasi_timda_updated_at',
            ]);
        });
    }
};

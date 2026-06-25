<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ikk_reports', function (Blueprint $table) {
            $table->enum('period', ['annual', 'TW1', 'TW2', 'TW3', 'TW4'])->default('annual')->after('year');
            $table->unique(['ikk_master_id', 'user_id', 'year', 'period'], 'ikk_reports_unique_period');
        });
    }

    public function down(): void
    {
        Schema::table('ikk_reports', function (Blueprint $table) {
            $table->dropUnique('ikk_reports_unique_period');
            $table->dropColumn('period');
        });
    }
};

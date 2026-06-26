<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasIndex('ikk_reports', 'ikk_master_id_user_id_year')) {
            Schema::table('ikk_reports', function (Blueprint $table) {
                $table->dropUnique('ikk_master_id_user_id_year');
            });
        }
    }

    public function down(): void
    {
        Schema::table('ikk_reports', function (Blueprint $table) {
            $table->unique(['ikk_master_id', 'user_id', 'year'], 'ikk_master_id_user_id_year');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('spm_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spm_master_id')->constrained('spm_masters')->cascadeOnDelete();
            $table->foreignId('agency_id')->constrained('agencies')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->integer('year');
            $table->enum('period', ['annual', 'TW1', 'TW2', 'TW3', 'TW4'])->default('annual');
            $table->decimal('target', 20, 3);
            $table->decimal('capaian', 20, 3);
            $table->decimal('persentase', 20, 7);
            $table->string('file', 255)->nullable();
            $table->timestamps();

            // Dikunci pada agency_id, bukan user_id, agar tetap benar bila satu SKPD punya
            // lebih dari satu user. Tanpa soft delete supaya periode yang dihapus bisa diisi ulang.
            $table->unique(['spm_master_id', 'agency_id', 'year', 'period'], 'spm_reports_unique_period');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spm_reports');
    }
};

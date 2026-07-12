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
        Schema::table('standar_kompetensi_jabatan', function (Blueprint $table) {
            $table->index('kompetensi_id', 'standar_kompetensi_jabatan_kompetensi_id_index');
            $table->dropUnique('standar_jabatan_kompetensi_unique');
            $table->unique(['jenjang_jabatan_id', 'kompetensi_id'], 'standar_jenjang_kompetensi_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('standar_kompetensi_jabatan', function (Blueprint $table) {
            $table->dropUnique('standar_jenjang_kompetensi_unique');
            $table->unique(['kompetensi_id'], 'standar_jabatan_kompetensi_unique');
        });
    }
};

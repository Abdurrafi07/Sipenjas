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
        // Clear old data as it is no longer compatible with the new structure
        \DB::table('standar_kompetensi_jabatan')->truncate();

        Schema::table('standar_kompetensi_jabatan', function (Blueprint $table) {
            $table->dropForeign(['jabatan_fungsional_id']);
            $table->dropColumn('jabatan_fungsional_id');
            
            $table->foreignId('jenjang_jabatan_id')->after('id')->constrained('jenjang_jabatan')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        \DB::table('standar_kompetensi_jabatan')->truncate();

        Schema::table('standar_kompetensi_jabatan', function (Blueprint $table) {
            $table->dropForeign(['jenjang_jabatan_id']);
            $table->dropColumn('jenjang_jabatan_id');
            
            $table->foreignId('jabatan_fungsional_id')->after('id')->constrained('jabatan_fungsional')->cascadeOnDelete();
        });
    }
};

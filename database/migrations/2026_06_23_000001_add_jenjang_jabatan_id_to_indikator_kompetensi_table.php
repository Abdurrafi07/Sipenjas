<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('indikator_kompetensi', function (Blueprint $table) {
            if (!Schema::hasColumn('indikator_kompetensi', 'jenjang_jabatan_id')) {
                $table->foreignId('jenjang_jabatan_id')
                    ->nullable()
                    ->after('kompetensi_id')
                    ->constrained('jenjang_jabatan')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('indikator_kompetensi', function (Blueprint $table) {
            if (Schema::hasColumn('indikator_kompetensi', 'jenjang_jabatan_id')) {
                $table->dropConstrainedForeignId('jenjang_jabatan_id');
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_pengembangan', function (Blueprint $table) {
            $table->enum('bentuk_pengembangan_karier', ['horizontal', 'vertikal', 'diagonal'])->nullable()->after('dikembangkan_kompetensi');
            $table->unsignedTinyInteger('waktu_pelaksanaan_tahun')->nullable()->after('bentuk_pengembangan_karier');
            $table->enum('prosedur_pengisian_jabatan', ['seleksi_terbuka', 'seleksi_tertutup'])->nullable()->after('waktu_pelaksanaan_tahun');
            $table->enum('mekanisme_pengisian_jabatan', ['jalur_reguler', 'jalur_percepatan'])->nullable()->after('prosedur_pengisian_jabatan');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_pengembangan', function (Blueprint $table) {
            $table->dropColumn([
                'bentuk_pengembangan_karier',
                'waktu_pelaksanaan_tahun',
                'prosedur_pengisian_jabatan',
                'mekanisme_pengisian_jabatan',
            ]);
        });
    }
};

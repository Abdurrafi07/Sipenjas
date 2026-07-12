<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pegawai_jabatan_histories', function (Blueprint $table) {
            $table->string('jabatan_sebelumnya')->nullable()->after('tanggal_mulai_jabatan');
            $table->string('jenjang_sebelumnya')->nullable()->after('jabatan_sebelumnya');
            $table->string('jabatan_saat_ini')->nullable()->after('jenjang_sebelumnya');
            $table->string('jenjang_saat_ini')->nullable()->after('jabatan_saat_ini');
        });
    }

    public function down(): void
    {
        Schema::table('pegawai_jabatan_histories', function (Blueprint $table) {
            $table->dropColumn([
                'jabatan_sebelumnya',
                'jenjang_sebelumnya',
                'jabatan_saat_ini',
                'jenjang_saat_ini',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('jabatan_fungsional', function (Blueprint $table) {
            $table->foreignId('unit_kerja_id')
                ->nullable()
                ->after('kategori')
                ->constrained('unit_kerja')
                ->nullOnDelete();
        });

        $unitKerjaIds = DB::table('unit_kerja')->pluck('id', 'nama_unit');

        $jabatanUnitKerja = DB::table('jabatan_fungsional')
            ->join('pegawai', 'jabatan_fungsional.id', '=', 'pegawai.jabatan_fungsional_id')
            ->select('jabatan_fungsional.nama_jabatan', 'pegawai.unit_kerja', DB::raw('COUNT(*) as total'))
            ->whereNotNull('pegawai.unit_kerja')
            ->where('pegawai.unit_kerja', '!=', '')
            ->groupBy('jabatan_fungsional.nama_jabatan', 'pegawai.unit_kerja')
            ->orderBy('jabatan_fungsional.nama_jabatan')
            ->orderByDesc('total')
            ->get()
            ->groupBy('nama_jabatan')
            ->map(fn ($items) => $items->first()->unit_kerja);

        foreach ($jabatanUnitKerja as $namaJabatan => $namaUnitKerja) {
            if ($unitKerjaIds->has($namaUnitKerja)) {
                DB::table('jabatan_fungsional')
                    ->where('nama_jabatan', $namaJabatan)
                    ->update(['unit_kerja_id' => $unitKerjaIds[$namaUnitKerja]]);
            }
        }

        $defaultUnitKerjaId = $unitKerjaIds->first();

        if ($defaultUnitKerjaId) {
            DB::table('jabatan_fungsional')
                ->whereNull('unit_kerja_id')
                ->update(['unit_kerja_id' => $defaultUnitKerjaId]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('jabatan_fungsional', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_kerja_id');
        });
    }
};

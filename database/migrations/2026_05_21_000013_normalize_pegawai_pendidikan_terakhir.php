<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('pegawai')
            ->whereIn('pendidikan_terakhir', ['SMA/SMK', 'SMA', 'SMK', 'MA'])
            ->update(['pendidikan_terakhir' => 'SMA/SMK/MA/Sederajat']);

        foreach (['D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'] as $jenjang) {
            DB::table('pegawai')
                ->where('pendidikan_terakhir', 'like', $jenjang . ' %')
                ->update(['pendidikan_terakhir' => $jenjang]);
        }
    }

    public function down(): void
    {
        //
    }
};

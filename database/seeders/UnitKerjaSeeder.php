<?php

namespace Database\Seeders;

use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class UnitKerjaSeeder extends Seeder
{
    public const PERANGKAT_DAERAH = [
        'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia',
        'Sekretariat Daerah',
        'Inspektorat Daerah',
        'Badan Perencanaan Pembangunan Daerah',
        'Dinas Komunikasi Informatika dan Persandian',
    ];

    public function run(): void
    {
        foreach (self::PERANGKAT_DAERAH as $namaUnit) {
            UnitKerja::updateOrCreate(['nama_unit' => $namaUnit]);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\JabatanFungsional;
use App\Models\JenjangJabatan;
use App\Models\UnitKerja;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class JabatanFungsionalSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (JenjangJabatan::DEFAULTS as $jenjang) {
            JenjangJabatan::updateOrCreate(
                ['kode' => $jenjang['kode']],
                $jenjang
            );
        }

        // Delete Keterampilan jenjang records that may exist from previous seeds
        JenjangJabatan::where('kategori', 'Keterampilan')->get()->each(function ($jenjang) {
            // Reassign jabatan fungsional that used Keterampilan jenjang to Ahli Pertama
            $ahliPertama = JenjangJabatan::where('kode', 'ahli_pertama')->first();
            if ($ahliPertama) {
                JabatanFungsional::where('jenjang_jabatan_id', $jenjang->id)
                    ->update(['jenjang_jabatan_id' => $ahliPertama->id, 'kategori' => 'Keahlian']);
            }
            $jenjang->delete();
        });

        $jabatan = [
            ['nama_jabatan' => 'Analis Sumber Daya Manusia Aparatur', 'unit_kerja' => 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia'],
            ['nama_jabatan' => 'Asesor Sumber Daya Manusia Aparatur', 'unit_kerja' => 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia'],
            ['nama_jabatan' => 'Auditor Kepegawaian', 'unit_kerja' => 'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia'],
            ['nama_jabatan' => 'Pranata Hubungan Masyarakat', 'unit_kerja' => 'Sekretariat Daerah'],
            ['nama_jabatan' => 'Auditor', 'unit_kerja' => 'Inspektorat Daerah'],
            ['nama_jabatan' => 'Perencana', 'unit_kerja' => 'Badan Perencanaan Pembangunan Daerah'],
            ['nama_jabatan' => 'Pranata Komputer', 'unit_kerja' => 'Dinas Komunikasi Informatika dan Persandian'],
        ];

        $jenjangKeahlian = ['ahli_pertama', 'ahli_muda', 'ahli_madya', 'ahli_utama'];

        foreach ($jabatan as $item) {
            $unitKerja = UnitKerja::firstOrCreate(['nama_unit' => $item['unit_kerja']]);

            foreach ($jenjangKeahlian as $jenjangKode) {
                $jenjangJabatan = JenjangJabatan::where('kode', $jenjangKode)->firstOrFail();

                JabatanFungsional::updateOrCreate(
                    [
                        'nama_jabatan' => $item['nama_jabatan'],
                        'jenjang_jabatan_id' => $jenjangJabatan->id,
                    ],
                    [
                        'kategori' => 'Keahlian',
                        'unit_kerja_id' => $unitKerja->id,
                    ]
                );
            }
        }

        // Clean up any jabatan that still have Keterampilan kategori
        JabatanFungsional::where('kategori', 'Keterampilan')->update(['kategori' => 'Keahlian']);
    }
}

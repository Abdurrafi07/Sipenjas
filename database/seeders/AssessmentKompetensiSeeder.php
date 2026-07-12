<?php

namespace Database\Seeders;

use App\Models\IndikatorKompetensi;
use App\Models\JabatanFungsional;
use App\Models\JenjangJabatan;
use App\Models\Kompetensi;
use App\Models\RekomendasiPelatihan;
use App\Models\StandarKompetensiJabatan;
use Illuminate\Database\Seeder;

class AssessmentKompetensiSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedKompetensiDasar();
        $this->seedStandarJabatan();
    }

    private function seedKompetensiDasar(): void
    {
        $items = [
            'manajerial' => [
                'Integritas',
                'Kerja Sama',
                'Komunikasi',
                'Orientasi pada Hasil',
                'Pelayanan Publik',
                'Pengembangan Diri dan Orang Lain',
                'Mengelola Perubahan',
                'Pengambilan Keputusan',
            ],
            'sosial_kultural' => ['Perekat Bangsa'],
        ];

        foreach ($items as $jenis => $names) {
            foreach ($names as $name) {
                $kompetensi = Kompetensi::updateOrCreate(
                    ['nama_kompetensi' => $name],
                    [
                        'jenis_kompetensi' => $jenis,
                        'deskripsi' => $this->deskripsi($jenis, $name),
                    ]
                );

                $this->seedIndikator($kompetensi);
                $this->seedRekomendasi($kompetensi);
            }
        }
    }

    private function seedIndikator(Kompetensi $kompetensi): void
    {
        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $kompetensi->nama_kompetensi), 0, 3));
        $jenjangList = JenjangJabatan::orderBy('id')->get();

        foreach ($jenjangList as $jenjang) {
            foreach ($this->questionsForJenjang($kompetensi, $jenjang) as $index => $question) {
                IndikatorKompetensi::updateOrCreate(
                    [
                        'kompetensi_id' => $kompetensi->id,
                        'jenjang_jabatan_id' => $jenjang->id,
                        'kode_indikator' => $prefix . '-' . strtoupper($jenjang->kode) . '-' . ($index + 1),
                    ],
                    ['pertanyaan' => $question]
                );
            }
        }
    }

    private function questionsForJenjang(Kompetensi $kompetensi, JenjangJabatan $jenjang): array
    {
        $nama = $kompetensi->nama_kompetensi;

        return match ($jenjang->kode) {
            'pemula' => [
                "Saya memahami aturan dasar {$nama} sesuai arahan atasan langsung.",
                "Saya mampu melaksanakan tugas sederhana yang berkaitan dengan {$nama} dengan pendampingan.",
                "Saya mampu mencatat kendala pelaksanaan {$nama} untuk dilaporkan kepada atasan.",
            ],
            'terampil' => [
                "Saya mampu menerapkan prosedur operasional {$nama} secara mandiri pada pekerjaan rutin.",
                "Saya mampu memilih langkah kerja yang tepat saat menangani masalah umum terkait {$nama}.",
                "Saya mampu menyusun dokumentasi hasil kerja {$nama} dengan tertib dan dapat diperiksa.",
            ],
            'mahir' => [
                "Saya mampu menganalisis permasalahan teknis atau layanan yang berkaitan dengan {$nama}.",
                "Saya mampu memperbaiki kualitas proses kerja {$nama} berdasarkan evaluasi pekerjaan.",
                "Saya mampu membimbing pegawai lain dalam penerapan {$nama} pada pekerjaan sejenis.",
            ],
            'penyelia' => [
                "Saya mampu mengoordinasikan pelaksanaan {$nama} pada tim atau kelompok kerja.",
                "Saya mampu mengendalikan mutu hasil kerja tim yang berkaitan dengan {$nama}.",
                "Saya mampu memberi rekomendasi perbaikan prosedur {$nama} kepada pimpinan.",
            ],
            'keterampilan' => [
                "Saya mampu menerapkan {$nama} sesuai prosedur kerja jabatan fungsional keterampilan.",
                "Saya mampu menyelesaikan tugas teknis {$nama} dengan ketelitian dan konsistensi.",
                "Saya mampu melaporkan hasil pelaksanaan {$nama} sebagai bahan evaluasi atasan.",
            ],
            'ahli_pertama' => [
                "Saya memahami konsep, regulasi, dan standar kerja {$nama} pada jabatan saya.",
                "Saya mampu menerapkan analisis dasar {$nama} untuk menyelesaikan tugas jabatan.",
                "Saya mampu menyusun laporan hasil pelaksanaan {$nama} secara sistematis.",
            ],
            'ahli_muda' => [
                "Saya mampu menganalisis kebutuhan dan permasalahan pekerjaan yang berkaitan dengan {$nama}.",
                "Saya mampu menyusun alternatif solusi berbasis data dalam penerapan {$nama}.",
                "Saya mampu mengevaluasi hasil penerapan {$nama} untuk perbaikan pekerjaan unit.",
            ],
            'ahli_madya' => [
                "Saya mampu merumuskan strategi atau pedoman pelaksanaan {$nama} lintas kegiatan.",
                "Saya mampu mengintegrasikan {$nama} dengan kebutuhan organisasi dan kebijakan perangkat daerah.",
                "Saya mampu membina penerapan {$nama} serta mengevaluasi dampaknya terhadap kinerja organisasi.",
            ],
            'ahli_utama' => [
                "Saya mampu mengembangkan kebijakan atau model penguatan {$nama} pada tingkat strategis.",
                "Saya mampu menjadi rujukan keahlian dalam penyelesaian isu kompleks terkait {$nama}.",
                "Saya mampu mengevaluasi arah pengembangan {$nama} untuk mendukung kebijakan pemerintah daerah.",
            ],
            default => [
                "Saya memahami tuntutan {$nama} pada jenjang jabatan saya.",
                "Saya mampu menerapkan {$nama} sesuai tanggung jawab jenjang jabatan saya.",
                "Saya mampu mengevaluasi penerapan {$nama} pada pekerjaan saya.",
            ],
        };
    }

    private function seedRekomendasi(Kompetensi $kompetensi): void
    {
        $jenjangList = JenjangJabatan::orderBy('id')->get();
        foreach ($jenjangList as $jenjang) {
            RekomendasiPelatihan::updateOrCreate(
                [
                    'kompetensi_id' => $kompetensi->id,
                    'jenjang_jabatan_id' => $jenjang->id,
                    'nama_pelatihan' => 'Pengembangan ' . $kompetensi->nama_kompetensi . ' untuk ' . $jenjang->nama_jenjang,
                ],
                [
                    'jenis_pelatihan' => 'Umum',
                    'bentuk_pelatihan' => 'non_klasikal',
                    'deskripsi' => 'Pelatihan untuk memenuhi kebutuhan pengembangan kompetensi ' . $kompetensi->nama_kompetensi . ' pada jenjang ' . $jenjang->nama_jenjang . '.',
                    'status' => 'aktif',
                ]
            );
        }
    }

    private function seedStandarJabatan(): void
    {
        $manajerial = Kompetensi::where('jenis_kompetensi', 'manajerial')->get();
        $sosial = Kompetensi::where('jenis_kompetensi', 'sosial_kultural')->get();

        JenjangJabatan::get()->each(function (JenjangJabatan $jenjang) use ($manajerial, $sosial) {
            foreach ($manajerial->merge($sosial) as $kompetensi) {
                $this->storeStandard($jenjang, $kompetensi);
            }
        });
    }

    private function storeStandard(JenjangJabatan $jenjang, Kompetensi $kompetensi): void
    {
        StandarKompetensiJabatan::updateOrCreate(
            [
                'jenjang_jabatan_id' => $jenjang->id,
                'kompetensi_id' => $kompetensi->id,
            ],
            [
                'level' => $this->levelFor($jenjang),
                'deskripsi' => 'Standar kompetensi ' . $kompetensi->nama_kompetensi . ' untuk jenjang ' . $jenjang->nama_jenjang . '.',
            ]
        );
    }

    private function levelFor(JenjangJabatan $jenjang): int
    {
        return match ($jenjang->kode) {
            'ahli_utama' => 5,
            'ahli_madya', 'penyelia' => 4,
            'ahli_muda', 'mahir' => 3,
            default => 2,
        };
    }

    private function deskripsi(string $jenis, string $name): string
    {
        return match ($jenis) {
            'manajerial' => "Kompetensi manajerial {$name} sesuai format standar kompetensi jabatan ASN.",
            'sosial_kultural' => 'Kompetensi sosial kultural untuk membangun harmoni, persatuan, dan pelayanan inklusif.',
        };
    }
}

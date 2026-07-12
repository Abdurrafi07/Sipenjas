<?php

namespace Database\Seeders;

use App\Models\Pegawai;
use App\Models\JabatanFungsional;
use App\Models\User;
use App\Models\AssessmentKompetensi;
use App\Services\AssessmentKompetensiService;
use App\Support\PegawaiOptions;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PegawaiSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = Faker::create('id_ID');

        // Master Data
        $jabatanIdsByUnitKerja = JabatanFungsional::query()
            ->join('unit_kerja', 'jabatan_fungsional.unit_kerja_id', '=', 'unit_kerja.id')
            ->select('jabatan_fungsional.id', 'unit_kerja.nama_unit')
            ->get()
            ->groupBy('nama_unit')
            ->map(fn ($items) => $items->pluck('id')->all());
        $unitKerja = $jabatanIdsByUnitKerja->keys()->values()->all();

        if (empty($unitKerja)) {
            $this->command->warn('Tidak ada unit kerja. Seeder pegawai dibatalkan.');
            return;
        }

        $pendidikan = PegawaiOptions::pendidikan();
        $tempatLahir = ['Bandung', 'Bogor', 'Cirebon', 'Bekasi', 'Depok', 'Tasikmalaya', 'Cimahi'];

        // Nama-nama spesifik yang diminta
        $specificNames = [
            'Andi Pratama',
            'Budi Santoso',
            'Citra Lestari',
            'Dewi Maharani',
            'Eko Prasetyo'
        ];

        $service = app(AssessmentKompetensiService::class);
        $tahun = date('Y');

        for ($i = 1; $i <= 50; $i++) {
            $namaLengkap = $i <= count($specificNames) ? $specificNames[$i - 1] : $faker->name();
            $nip = '1980' . str_pad($i, 4, '0', STR_PAD_LEFT) . '2010011' . str_pad($i, 3, '0', STR_PAD_LEFT);
            $email = 'pegawai' . $i . '@demo.com'; // Fake email

            $unitKerjaRandom = $faker->randomElement($unitKerja);
            $jabatanUnitIds = $jabatanIdsByUnitKerja->get($unitKerjaRandom, []);
            $jabatanId = count($jabatanUnitIds) > 0 ? $faker->randomElement($jabatanUnitIds) : null;
            $jabatan = JabatanFungsional::find($jabatanId);

            $golonganRandom = $faker->randomElement($this->golonganByJenjang($jabatan?->jenjang_jabatan?->kode ?? null));

            // Status distribution
            if ($i <= 10) {
                // 1-10: Belum divalidasi (pending)
                $statusValidasi = 'pending';
                $isAssessment = false;
            } elseif ($i <= 40) {
                // 11-40: Sudah divalidasi & Sudah Assessment (30 orang)
                $statusValidasi = 'disetujui';
                $isAssessment = true;
                // 11-25: Perlu pelatihan (15 orang)
                // 26-40: Kompeten (15 orang)
                $isKompeten = $i > 25;
            } else {
                // 41-50: Sudah divalidasi & Belum Assessment (10 orang)
                $statusValidasi = 'disetujui';
                $isAssessment = false;
            }

            $pegawai = Pegawai::updateOrCreate(
                ['nip' => $nip],
                [
                    'nama_lengkap' => $namaLengkap,
                    'tempat_lahir' => $faker->randomElement($tempatLahir),
                    'tanggal_lahir' => $faker->dateTimeBetween('-50 years', '-25 years')->format('Y-m-d'),
                    'jenis_kelamin' => $faker->randomElement(['Laki-laki', 'Perempuan']),
                    'alamat' => $faker->address(),
                    'no_hp' => '0812' . $faker->numerify('########'),
                    'email' => $email,
                    'unit_kerja' => $unitKerjaRandom,
                    'pendidikan_terakhir' => $faker->randomElement($pendidikan),
                    'golongan' => $golonganRandom,
                    'jabatan_fungsional_id' => $jabatanId,
                    'tanggal_mulai_jabatan' => $faker->dateTimeBetween('-10 years', '-1 years')->format('Y-m-d'),
                    'status_validasi' => $statusValidasi,
                ]
            );

            // Jika status = disetujui, buatkan User (Role: pegawai)
            if ($statusValidasi === 'disetujui') {
                User::updateOrCreate(
                    ['email' => $email],
                    [
                        'name' => $namaLengkap,
                        'password' => Hash::make('password123'),
                        'role' => 'pegawai',
                        'pegawai_id' => $pegawai->id,
                        'email_verified_at' => now(),
                    ]
                );

                // Buat Assessment Jika Diperlukan
                if ($isAssessment && $jabatan) {
                    $hasil = $service->hasil($pegawai, $tahun);
                    $indikatorIds = collect($hasil['rows'])->pluck('indikator.id')->all();
                    
                    if (!empty($indikatorIds)) {
                        $jawabanList = [];
                        foreach ($indikatorIds as $index => $id) {
                            if ($isKompeten) {
                                $jawaban = 'ya'; // Semuanya Ya -> Kompeten
                            } else {
                                // 50% Ya, 50% Tidak -> Pasti Perlu Pelatihan
                                $jawaban = ($index % 2 == 0) ? 'tidak' : 'ya';
                            }
                            
                            $jawabanList[$id] = $jawaban;

                            AssessmentKompetensi::updateOrCreate(
                                [
                                    'pegawai_id' => $pegawai->id,
                                    'indikator_kompetensi_id' => $id,
                                    'periode_tahun' => $tahun,
                                ],
                                [
                                    'jawaban' => $jawaban,
                                    'status' => 'submitted',
                                ]
                            );
                        }
                        
                        // Hitung rekomendasi & masukkan ke pivot
                        $hasilBaru = $service->hasil($pegawai, $tahun);
                        $pelatihanIds = collect($hasilBaru['rekomendasi'])->pluck('id')->toArray();
                        $pegawai->pilihanPelatihan()->wherePivot('periode_tahun', $tahun)->detach();
                        if (!empty($pelatihanIds)) {
                            $pivotData = array_fill_keys($pelatihanIds, ['periode_tahun' => $tahun]);
                            $pegawai->pilihanPelatihan()->attach($pivotData);
                        }
                    }
                }
            }
        }

        $this->command->info('Successfully created 50 Pegawai for Deployment (Demo Skripsi)!');
    }

    private function golonganByJenjang(?string $jenjang): array
    {
        return match ($jenjang) {
            'pemula' => ['II/a'],
            'terampil' => ['II/b', 'II/c', 'II/d'],
            'mahir' => ['III/a', 'III/b'],
            'penyelia' => ['III/c', 'III/d'],
            'ahli_pertama' => ['III/a', 'III/b'],
            'ahli_muda' => ['III/c', 'III/d'],
            'ahli_madya' => ['IV/a', 'IV/b', 'IV/c'],
            'ahli_utama' => ['IV/d', 'IV/e'],
            default => ['III/a', 'III/b', 'III/c', 'III/d'],
        };
    }
}

<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use App\Models\JenjangJabatan;
use App\Models\UnitKerja;
use App\Models\JabatanFungsional;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AssessmentPegawaiTest extends TestCase
{
    use RefreshDatabase;

    protected $pegawaiUser;
    protected $pegawai;

    protected function setUp(): void
    {
        parent::setUp();
        
        $jenjang = JenjangJabatan::first(); // Should exist from migrations
        
        $unitKerja = UnitKerja::create(['nama_unit' => 'Dinas Pendidikan']);
        $jabatan = JabatanFungsional::create([
            'nama_jabatan' => 'Guru', 
            'unit_kerja_id' => $unitKerja->id, 
            'jenjang_jabatan_id' => $jenjang->id
        ]);
        
        $this->pegawai = Pegawai::create([
            'nip' => '199001012015021002',
            'nama_lengkap' => 'Pegawai Test',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jl. Pegawai',
            'no_hp' => '081234567891',
            'email' => 'pegawai@test.com',
            'unit_kerja' => $unitKerja->nama_unit,
            'pendidikan_terakhir' => 'S1',
            'golongan' => 'III/a',
            'jabatan_fungsional_id' => $jabatan->id,
            'tanggal_mulai_jabatan' => '2020-01-01',
            'status_validasi' => 'disetujui',
        ]);

        $this->pegawaiUser = User::create([
            'name' => 'Pegawai Test',
            'email' => 'pegawai@test.com',
            'password' => bcrypt('password123'),
            'role' => 'pegawai',
            'pegawai_id' => $this->pegawai->id,
        ]);

        // Jalankan seeder Assessment untuk mempopulasikan Kompetensi & Indikator
        $this->artisan('db:seed', ['--class' => 'AssessmentKompetensiSeeder']);
    }

    public function test_bt_13_membuka_form_assessment()
    {
        $response = $this->actingAs($this->pegawaiUser)
                         ->get(route('pegawai.assessment.form'));
        
        $response->assertStatus(200);
        $response->assertViewIs('pegawai.assessment-kompetensi.form');
        $response->assertSee('Integritas'); // Salah satu nama kompetensi
    }

    public function test_bt_14_submit_assessment_lengkap()
    {
        // Ambil semua indikator untuk jenjang pegawai ini
        $service = app(\App\Services\AssessmentKompetensiService::class);
        $hasil = $service->hasil($this->pegawai, date('Y'));
        $indikatorIds = collect($hasil['rows'])->pluck('indikator.id')->all();

        // Buat mock jawaban
        $jawaban = [];
        foreach ($indikatorIds as $id) {
            $jawaban[$id] = 'ya';
        }

        $response = $this->actingAs($this->pegawaiUser)
                         ->post(route('pegawai.assessment.store'), [
                             'periode_tahun' => date('Y'),
                             'jawaban' => $jawaban
                         ]);

        $response->assertRedirect(route('pegawai.assessment.hasil', ['tahun' => date('Y')]));
        $response->assertSessionHas('success');

        // Pastikan tersimpan di DB
        $this->assertDatabaseHas('assessment_kompetensi', [
            'pegawai_id' => $this->pegawai->id,
            'periode_tahun' => date('Y'),
            'jawaban' => 'ya',
        ]);
    }

    public function test_bt_15_submit_assessment_tidak_lengkap()
    {
        $service = app(\App\Services\AssessmentKompetensiService::class);
        $hasil = $service->hasil($this->pegawai, date('Y'));
        $indikatorIds = collect($hasil['rows'])->pluck('indikator.id')->all();

        $jawaban = [];
        // Lewatkan indikator pertama
        foreach (array_slice($indikatorIds, 1) as $id) {
            $jawaban[$id] = 'ya';
        }

        $response = $this->actingAs($this->pegawaiUser)
                         ->post(route('pegawai.assessment.store'), [
                             'periode_tahun' => date('Y'),
                             'jawaban' => $jawaban
                         ]);

        $response->assertSessionHasErrors(['jawaban']);
    }

    public function test_bt_16_melihat_hasil_assessment()
    {
        $response = $this->actingAs($this->pegawaiUser)
                         ->get(route('pegawai.assessment.hasil'));

        $response->assertStatus(200);
        $response->assertViewIs('pegawai.assessment-kompetensi.hasil');
    }

    public function test_bt_17_melihat_rekomendasi_pelatihan()
    {
        $response = $this->actingAs($this->pegawaiUser)
                         ->get(route('pegawai.assessment.rekomendasi'));

        $response->assertStatus(200);
        $response->assertViewIs('pegawai.assessment-kompetensi.rekomendasi');
    }
}

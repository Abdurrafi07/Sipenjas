<?php

namespace Tests\Feature;

use App\Models\JabatanFungsional;
use App\Models\KodeAksesKantor;
use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendataanTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $unitKerja;
    protected $kodeAkses;
    protected $jabatan;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->unitKerja = UnitKerja::create([
            'nama_unit' => 'Dinas Pendidikan',
        ]);
        
        $this->jabatan = JabatanFungsional::create([
            'nama_jabatan' => 'Guru Ahli Pertama',
            'unit_kerja_id' => $this->unitKerja->id,
            'jenjang_jabatan_id' => 1,
        ]);
        
        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $this->kodeAkses = KodeAksesKantor::create([
            'unit_kerja_id' => $this->unitKerja->id,
            'created_by' => $admin->id,
            'kode' => 'DISDIK2026',
            'batas_penggunaan' => 10,
            'jumlah_digunakan' => 0,
            'aktif' => true,
            'kedaluwarsa_pada' => now()->addDays(7),
        ]);
        
        Storage::fake('public');
    }

    public function test_bt_01_mengakses_halaman_pendataan_dengan_kode_valid()
    {
        $response = $this->post(route('pegawai.access.verify'), [
            'kode' => 'DISDIK2026'
        ]);

        $response->assertRedirect(route('pegawai.form'));
        $response->assertSessionHas('success', 'Kode kantor berhasil diverifikasi.');
        
        $this->withSession(['kode_akses_kantor_id' => $this->kodeAkses->id]);
        
        $formResponse = $this->get(route('pegawai.form'));
        
        $formResponse->assertStatus(200);
        $formResponse->assertViewIs('public.form');
        $formResponse->assertSee($this->unitKerja->nama_unit);
    }

    public function test_bt_02_mengakses_halaman_pendataan_dengan_kode_salah()
    {
        $response = $this->post(route('pegawai.access.verify'), [
            'kode' => 'KODE-SALAH'
        ]);

        $response->assertSessionHasErrors(['kode']);
        
        $formResponse = $this->get(route('pegawai.form'));
        $formResponse->assertStatus(200);
        $formResponse->assertViewIs('public.office-code');
    }

    public function test_bt_03_mengisi_seluruh_data_valid_nip_18_digit_dan_upload_sk_pdf()
    {
        $this->withSession(['kode_akses_kantor_id' => $this->kodeAkses->id]);
        
        $file = UploadedFile::fake()->create('sk_pengangkatan.pdf', 500, 'application/pdf');

        $payload = [
            'nip' => '199001012015021001',
            'nama_lengkap' => 'Budi Santoso',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_hp' => '081234567890',
            'email' => 'budi.santoso@example.com',
            'unit_kerja' => $this->unitKerja->nama_unit,
            'pendidikan_terakhir' => 'S1',
            'golongan' => 'III/a',
            'jabatan_fungsional_id' => $this->jabatan->id,
            'tanggal_mulai_jabatan' => '2020-01-01',
            'file' => $file,
        ];

        $response = $this->post(route('pegawai.store'), $payload);

        $pegawai = Pegawai::where('nip', '199001012015021001')->first();
        
        $this->assertNotNull($pegawai);
        $this->assertEquals('pending', $pegawai->status_validasi);
        
        $this->assertCount(1, $pegawai->files);
        Storage::disk('public')->assertExists($pegawai->files->first()->path);

        $response->assertRedirect(route('pegawai.success', $pegawai->id));
        $response->assertSessionHas('success');
    }

    public function test_bt_04_mengisi_nip_kurang_dari_18_digit_atau_mengandung_huruf()
    {
        $this->withSession(['kode_akses_kantor_id' => $this->kodeAkses->id]);
        
        $payload = [
            'nip' => '123456789',
        ];

        $response = $this->post(route('pegawai.store'), $payload);
        $response->assertSessionHasErrors(['nip']);
        
        $payload['nip'] = '19900101201502100A';
        $response2 = $this->post(route('pegawai.store'), $payload);
        $response2->assertSessionHasErrors(['nip']);
    }

    public function test_bt_05_tidak_mengunggah_dokumen_sk_kosong()
    {
        $this->withSession(['kode_akses_kantor_id' => $this->kodeAkses->id]);
        
        $payload = [
            'nip' => '199001012015021001',
            'nama_lengkap' => 'Budi Santoso',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_hp' => '081234567890',
            'email' => 'budi.santoso@example.com',
            'unit_kerja' => $this->unitKerja->nama_unit,
            'pendidikan_terakhir' => 'S1',
            'golongan' => 'III/a',
            'jabatan_fungsional_id' => $this->jabatan->id,
            'tanggal_mulai_jabatan' => '2020-01-01',
        ];

        $response = $this->post(route('pegawai.store'), $payload);
        
        $response->assertSessionHasErrors(['file']);
    }

    public function test_bt_06_mengunggah_sk_format_selain_pdf_atau_ukuran_besar()
    {
        $this->withSession(['kode_akses_kantor_id' => $this->kodeAkses->id]);
        
        $fileJpg = UploadedFile::fake()->image('foto.jpg');

        $payload = [
            'nip' => '199001012015021001',
            'nama_lengkap' => 'Budi Santoso',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_hp' => '081234567890',
            'email' => 'budi.santoso@example.com',
            'unit_kerja' => $this->unitKerja->nama_unit,
            'pendidikan_terakhir' => 'S1',
            'golongan' => 'III/a',
            'jabatan_fungsional_id' => $this->jabatan->id,
            'tanggal_mulai_jabatan' => '2020-01-01',
            'file' => $fileJpg,
        ];

        $response = $this->post(route('pegawai.store'), $payload);
        
        $response->assertSessionHasErrors(['file']);
        
        $fileBesar = UploadedFile::fake()->create('besar.pdf', 2000, 'application/pdf');
        $payload['file'] = $fileBesar;
        
        $response2 = $this->post(route('pegawai.store'), $payload);
        $response2->assertSessionHasErrors(['file']);
    }

    public function test_bt_07_memperbaiki_data_yang_ditolak_admin()
    {
        $pegawai = Pegawai::create([
            'nip' => '199001012015021001',
            'nama_lengkap' => 'Budi Santoso',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_hp' => '081234567890',
            'email' => 'budi.santoso@example.com',
            'unit_kerja' => $this->unitKerja->nama_unit,
            'pendidikan_terakhir' => 'S1',
            'golongan' => 'III/a',
            'jabatan_fungsional_id' => $this->jabatan->id,
            'tanggal_mulai_jabatan' => '2020-01-01',
            'status_validasi' => 'ditolak',
            'catatan_penolakan' => 'File SK salah, tolong unggah yang baru.',
        ]);

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'pegawai.correction.edit',
            now()->addDays(1),
            ['pegawai' => $pegawai->id]
        );
        
        $formResponse = $this->get($url);
        $formResponse->assertStatus(200);
        $formResponse->assertViewIs('public.form');
        
        $updateUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'pegawai.correction.update',
            now()->addDays(1),
            ['pegawai' => $pegawai->id]
        );
        
        $payload = [
            'nip' => '199001012015021001',
            'nama_lengkap' => 'Budi Santoso Update',
            'tempat_lahir' => 'Jakarta',
            'tanggal_lahir' => '1990-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'alamat' => 'Jl. Pendidikan No. 1',
            'no_hp' => '081234567890',
            'email' => 'budi.santoso@example.com',
            'unit_kerja' => $this->unitKerja->nama_unit,
            'pendidikan_terakhir' => 'S1',
            'golongan' => 'III/a',
            'jabatan_fungsional_id' => $this->jabatan->id,
            'tanggal_mulai_jabatan' => '2020-01-01',
        ];

        $response = $this->post($updateUrl, $payload);
        
        $pegawai->refresh();
        $this->assertEquals('Budi Santoso Update', $pegawai->nama_lengkap);
        $this->assertEquals('pending', $pegawai->status_validasi);
        $this->assertNull($pegawai->catatan_penolakan);
        
        $response->assertRedirect(route('pegawai.success', $pegawai->id));
    }
}

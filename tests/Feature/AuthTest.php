<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected $adminUser;
    protected $pegawaiUser;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->adminUser = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password123'),
            'role' => 'super_admin',
        ]);
        
        $unitKerja = \App\Models\UnitKerja::create(['nama_unit' => 'Dinas Pendidikan']);
        $jabatan = \App\Models\JabatanFungsional::create(['nama_jabatan' => 'Guru', 'unit_kerja_id' => $unitKerja->id, 'jenjang_jabatan_id' => 1]);
        
        $pegawai = Pegawai::create([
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
            'pegawai_id' => $pegawai->id,
        ]);
    }

    public function test_bt_08_login_berhasil_admin()
    {
        $response = $this->post(route('login'), [
            'email' => 'admin@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($this->adminUser);
        $response->assertRedirect(route('admin.dashboard'));
    }

    public function test_bt_08_login_berhasil_pegawai()
    {
        $response = $this->post(route('login'), [
            'email' => 'pegawai@test.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($this->pegawaiUser);
        
        $response->assertRedirect(); // Laravel Fortify/Breeze redirect
    }

    public function test_bt_09_login_email_tidak_terdaftar()
    {
        $response = $this->post(route('login'), [
            'email' => 'salah@test.com',
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
    }

    public function test_bt_10_login_password_salah()
    {
        $response = $this->post(route('login'), [
            'email' => 'admin@test.com',
            'password' => 'passwordsalah',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']); 
    }

    public function test_bt_11_mengakses_halaman_admin_tanpa_login()
    {
        $response = $this->get(route('admin.dashboard'));
        $response->assertRedirect(route('login'));
        
        $response2 = $this->get(route('admin.pegawai.index'));
        $response2->assertRedirect(route('login'));
    }

    public function test_bt_12_logout_berhasil()
    {
        $this->actingAs($this->adminUser);
        $this->assertAuthenticatedAs($this->adminUser);

        $response = $this->post(route('logout'));
        
        $this->assertGuest();
        $response->assertRedirect(route('login')); // Laravel by default sometimes redirects to / atau /login, ini sesuai dengan hasil test yang redirect ke /login
    }
}

<?php

namespace Tests\Feature;

use App\Pasien;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AksesTest extends TestCase
{
    use RefreshDatabase;

    public static function jalurApi(): array
    {
        return array_map(fn ($p) => [$p], ['data', 'daftar', 'dokter', 'perawat', 'ruang', 'shift', 'inap', 'bayar']);
    }

    #[DataProvider('jalurApi')]
    public function test_api_menolak_permintaan_tanpa_token(string $jalur): void
    {
        $pasien = $this->pasien();

        $this->get("/api/$jalur")->assertUnauthorized();
        $this->get("/api/$jalur/1")->assertUnauthorized();
        $this->post("/api/$jalur", $this->isian())->assertUnauthorized();
        $this->put("/api/$jalur/{$pasien->id}", ['nama_pasien' => 'Diubah'])->assertUnauthorized();
        $this->delete("/api/$jalur/{$pasien->id}")->assertUnauthorized();

        $this->assertSame(1, Pasien::count());
        $this->assertSame('Pasien Karangan', $pasien->fresh()->nama_pasien);
    }

    public function test_api_dengan_token_mengikuti_peran_dan_bentuk_respons_lama(): void
    {
        $this->pasien();
        $petugas = $this->pengguna('petugas')->createToken('uji', ['*'], now()->addDay())->plainTextToken;

        $this->withToken($petugas)->getJson('/api/data')->assertOk()
            ->assertJsonPath('pesan', 'Success')->assertJsonPath('data.0.nama_pasien', 'Pasien Karangan')
            ->assertJsonMissingPath('data.0.kunci_antrean');
        $this->withToken($petugas)->getJson('/api/daftar')->assertOk()->assertJsonCount(1, 'data');
        $this->withToken($petugas)->getJson('/api/bayar')->assertForbidden();
        $this->withToken($petugas)->deleteJson('/api/data/1')->assertForbidden();
        $this->withToken($petugas)->getJson('/api/dokter')->assertOk()->assertJsonMissingPath('data.0.alamat_dokter');
    }

    public function test_token_kedaluwarsa_ditolak(): void
    {
        $token = $this->pengguna()->createToken('lama', ['*'], now()->subMinute())->plainTextToken;

        $this->withToken($token)->getJson('/api/data')->assertUnauthorized();
    }

    public function test_halaman_staf_meminta_masuk(): void
    {
        foreach (['dash', 'home', 'pasien', 'daftar', 'daftar_aktif', 'daftar_selesai', 'dokter', 'perawat', 'ruang',
            'inap', 'bayar', 'shift', 'spesialisasi', 'poli', 'register', 'log-audit'] as $path) {
            $this->get("/$path")->assertRedirect('/login');
        }
    }

    public function test_orang_luar_tidak_bisa_mendaftarkan_akun(): void
    {
        $this->post('/register', [
            'name' => 'Orang Luar', 'email' => 'luar@example.test', 'peran' => 'admin',
            'password' => 'sandi-uji-panjang', 'password_confirmation' => 'sandi-uji-panjang',
        ])->assertRedirect('/login');

        $this->actingAs($this->pengguna('petugas'))->post('/register', [])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'luar@example.test']);
    }

    public function test_admin_membuat_akun_dengan_peran(): void
    {
        $this->actingAs($this->pengguna('admin'))->post('/register', [
            'name' => 'Kasir Uji', 'email' => 'kasir@example.test', 'peran' => 'kasir',
            'password' => 'sandi-uji-panjang', 'password_confirmation' => 'sandi-uji-panjang',
        ])->assertRedirect('/register');

        $this->assertTrue(User::where('email', 'kasir@example.test')->first()->hasRole('kasir'));
    }

    public static function batasPeran(): array
    {
        return [
            'petugas' => ['petugas', ['/daftar', '/pasien/create', '/inap'], ['/bayar', '/register', '/log-audit', '/dokter/create']],
            'medis' => ['medis', ['/daftar', '/pasien', '/inap'], ['/bayar', '/pasien/create', '/daftar/create', '/ruang/create']],
            'kasir' => ['kasir', ['/bayar', '/bayar/create', '/dash', '/dokter'], ['/pasien', '/daftar', '/daftar_aktif', '/inap']],
            'tanpa peran' => [null, [], ['/dash', '/pasien', '/daftar', '/dokter', '/bayar']],
        ];
    }

    #[DataProvider('batasPeran')]
    public function test_batas_peran(?string $peran, array $boleh, array $dilarang): void
    {
        $this->pasien();
        $this->actingAs($this->pengguna($peran));

        foreach ($boleh as $path) {
            $this->get($path)->assertOk();
        }
        foreach ($dilarang as $path) {
            $this->get($path)->assertForbidden();
        }
    }

    public function test_medis_boleh_mengisi_obat_petugas_tidak(): void
    {
        $pasien = $this->pasien();
        $isi = $this->isian(['obat' => 'Obat Karangan']);

        $this->actingAs($this->pengguna('petugas'))->put("/pasien/{$pasien->id}", $isi)->assertRedirect('/pasien');
        $this->assertNull($pasien->fresh()->obat);

        $this->actingAs($this->pengguna('medis'))->put("/pasien/{$pasien->id}", $isi)->assertRedirect('/pasien');
        $this->assertSame('Obat Karangan', $pasien->fresh()->obat);
        $this->actingAs($this->pengguna('medis'))->delete("/pasien/{$pasien->id}")->assertForbidden();
    }

    public function test_api_tidak_membuka_catatan_obat_ke_petugas(): void
    {
        $pasien = $this->pasien();
        $pasien->update(['obat' => 'Obat Karangan']);

        Sanctum::actingAs($this->pengguna('petugas'));
        $this->getJson("/api/data/{$pasien->id}")->assertOk()->assertJsonMissingPath('data.0.obat');
        $this->getJson('/api/daftar')->assertOk()->assertJsonMissingPath('data.0.obat');

        Sanctum::actingAs($this->pengguna('medis'));
        $this->getJson("/api/data/{$pasien->id}")->assertJsonPath('data.0.obat', 'Obat Karangan');
    }

    public function test_sandi_bawaan_dari_seeder_lama_ditolak(): void
    {
        User::create(['name' => 'Lama', 'email' => 'admin@test.id', 'password' => '123456789'])->assignRole('admin');

        $this->post('/login', ['email' => 'admin@test.id', 'password' => '123456789'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_masuk_keluar_dan_pembatasan_percobaan(): void
    {
        $user = $this->pengguna();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'sandi-uji-panjang'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(2)->minutes();
        $this->post('/login', ['email' => $user->email, 'password' => 'sandi-uji-panjang'])->assertRedirect('/dash');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_header_keamanan_dan_tanpa_cache(): void
    {
        $this->get('/')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Content-Security-Policy');
        $respons = $this->actingAs($this->pengguna())->get('/pasien');
        $this->assertStringContainsString('no-store', $respons->headers->get('Cache-Control'));
    }
}

<?php

namespace Tests\Feature;

use App\Pasien;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    public function test_pendaftaran_pertama_berhasil_dan_tiket_milik_sendiri(): void
    {
        $this->post('/pendaftaran', $this->isian())->assertRedirect('/hasilDaftar');

        $this->assertSame(1, (int) Pasien::sole()->no_urut);
        $this->get('/hasilDaftar')->assertOk()->assertSee('Poli Contoh')
            ->assertDontSee('Pasien Karangan')->assertDontSee('0000-1111-2222');

        // Sesi lain tidak melihat tiket siapa pun.
        $this->flushSession();
        $this->get('/hasilDaftar')->assertRedirect('/');
    }

    public function test_tiket_tidak_berubah_saat_orang_lain_mendaftar(): void
    {
        $this->post('/pendaftaran', $this->isian());
        $this->pasien(['nama_pasien' => 'Orang Kedua']);

        $this->get('/hasilDaftar')->assertSee('<p class="nomor-besar">1</p>', false);
    }

    public function test_nomor_dihitung_per_tanggal_dan_tidak_dipakai_ulang(): void
    {
        $besok = today()->addDay()->toDateString();

        $this->assertSame(1, $this->pasien()->no_urut);
        $kedua = $this->pasien();
        $this->assertSame(2, $kedua->no_urut);
        $this->assertSame(1, $this->pasien(['tgl_periksa' => $besok])->no_urut);

        $kedua->delete();
        $this->assertSame(3, $this->pasien()->no_urut);

        // Daftar lebih awal untuk hari lain tidak mengacaukan nomor hari ini.
        $this->assertSame(2, $this->pasien(['tgl_periksa' => $besok])->no_urut);
        $this->assertSame(4, $this->pasien()->no_urut);
    }

    public function test_basis_data_menolak_nomor_kembar(): void
    {
        $satu = $this->pasien();

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('pasien')->insert(['kunci_antrean' => $satu->kunci_antrean] + $this->isian());
    }

    public function test_pindah_tanggal_memberi_nomor_baru(): void
    {
        $besok = today()->addDay()->toDateString();
        $this->pasien(['tgl_periksa' => $besok]);
        $pasien = $this->pasien();

        $this->actingAs($this->pengguna('petugas'))
            ->put("/daftar/{$pasien->id}", $this->isian(['tgl_periksa' => $besok]))->assertRedirect('/daftar');

        $this->assertSame(2, (int) $pasien->fresh()->no_urut);
    }

    public function test_halaman_publik_hanya_nomor_poli_status(): void
    {
        $this->pasien(['nama_pasien' => 'Nama Sangat Rahasia', 'alamat_pasien' => 'Alamat Rahasia 9', 'no_hp' => '0999-8888-7777']);

        $this->get('/')->assertOk()->assertSee('Poli Contoh')->assertSee('Dilayani')
            ->assertDontSee('Nama Sangat Rahasia')->assertDontSee('Alamat Rahasia 9')->assertDontSee('0999-8888-7777');
    }

    public static function isianSalah(): array
    {
        return [
            'nama kosong' => ['nama_pasien', ''],
            'nama terlalu panjang' => ['nama_pasien', str_repeat('a', 101)],
            'tanggal lewat' => ['tgl_periksa', '2000-01-01'],
            'terlalu jauh' => ['tgl_periksa', '2099-01-01'],
            'bukan tanggal' => ['tgl_periksa', 'besok'],
            'lahir di masa depan' => ['tgl_lahir', '2099-01-01'],
            'poli tidak ada' => ['keluhan', 999],
            'dokter tidak ada' => ['id_dokter', 999],
            'penjamin lain' => ['jenis_penjamin', 'lainnya'],
            'no hp huruf' => ['no_hp', 'abcdefgh'],
            'array' => ['alamat_pasien', ['x']],
        ];
    }

    #[DataProvider('isianSalah')]
    public function test_validasi(string $kolom, mixed $nilai): void
    {
        $this->post('/pendaftaran', $this->isian([$kolom => $nilai]))->assertSessionHasErrors($kolom);
        $this->assertSame(0, Pasien::count());
    }

    public function test_kolom_server_tidak_bisa_diisi_dari_luar(): void
    {
        $this->post('/pendaftaran', $this->isian(['no_urut' => 99, 'dicek' => 1, 'dirawat' => 1, 'obat' => 'sisipan', 'kunci_antrean' => 'x']));

        $pasien = Pasien::sole();
        $this->assertSame(1, (int) $pasien->no_urut);
        $this->assertEmpty($pasien->dicek);
        $this->assertNull($pasien->obat);
        $this->assertSame(today()->toDateString().'#1', $pasien->kunci_antrean);
    }

    public function test_pendaftaran_publik_dibatasi_lajunya(): void
    {
        foreach (range(1, 10) as $i) {
            $this->post('/pendaftaran', $this->isian())->assertRedirect('/hasilDaftar');
        }
        $this->post('/pendaftaran', $this->isian())->assertTooManyRequests();
    }

    public function test_url_lama_hasil_daftar_lewat_post_tidak_galat(): void
    {
        $this->post('/hasilDaftar')->assertRedirect('/');
    }

    public function test_antrean_berjalan_sampai_selesai(): void
    {
        $satu = $this->pasien(['nama_pasien' => 'Pertama']);
        $dua = $this->pasien(['nama_pasien' => 'Kedua']);
        $this->actingAs($this->pengguna('petugas'));

        $this->get('/daftar_aktif')->assertOk()->assertSee('Nomor antrean 1, silakan menuju Poli Contoh');
        $this->patch("/daftar_aktif/{$satu->id}")->assertRedirect('/daftar_aktif');
        $this->delete("/daftar/{$satu->id}")->assertStatus(409);
        $this->patch("/daftar_aktif/{$dua->id}");

        // Dulu halaman ini melempar ke "/" begitu tidak ada yang menunggu.
        $this->get('/daftar')->assertOk()->assertSee('sudah dilayani');
        $this->get('/daftar_selesai')->assertOk()->assertSee('Pertama')->assertSee('Kedua');
        $this->get('/daftar_aktif')->assertOk();
    }
}

<?php

namespace Tests\Feature;

use App\Bayar;
use App\Dokter;
use App\Inap;
use App\LogAudit;
use App\Pasien;
use App\Penyakit;
use App\Perawat;
use App\Poli;
use App\Ruang;
use App\Shift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DataTest extends TestCase
{
    use RefreshDatabase;

    public static function dataInduk(): array
    {
        return [
            'poli' => ['poli', 'poli', ['nama_poli' => 'Poli Baru'], ['nama_poli' => 'Poli Ganti']],
            'shift' => ['shift', 'shift', ['nama_shift' => 'Pagi'], ['nama_shift' => 'Sore']],
            'spesialisasi' => ['spesialisasi', 'penyakit', ['nama_penyakit' => 'Saraf'], ['nama_penyakit' => 'Jantung']],
            'ruang' => ['ruang', 'ruang', ['nama_ruang' => 'Melati', 'nama_gedung' => 'A'], ['nama_ruang' => 'Mawar', 'nama_gedung' => 'B']],
        ];
    }

    #[DataProvider('dataInduk')]
    public function test_siklus_data_induk(string $rute, string $tabel, array $baru, array $ubah): void
    {
        $this->actingAs($this->pengguna('admin'));

        $this->get("/$rute/create")->assertOk();
        $this->post("/$rute", [])->assertSessionHasErrors(array_keys($baru));
        $this->post("/$rute", $baru)->assertRedirect("/$rute");
        $this->assertDatabaseHas($tabel, $baru);
        $id = DB::table($tabel)->where($baru)->value('id');

        $this->get("/$rute")->assertOk()->assertSee(reset($baru));
        $this->get("/$rute?q=".urlencode(reset($baru)))->assertOk()->assertSee(reset($baru));
        $this->get("/$rute/$id")->assertOk();
        $this->get("/$rute/$id/edit")->assertOk();
        $this->put("/$rute/$id", $ubah)->assertRedirect("/$rute");
        $this->assertDatabaseHas($tabel, $ubah);
        $this->delete("/$rute/$id")->assertRedirect("/$rute");
        $this->get("/$rute/$id")->assertNotFound();
    }

    public function test_dokter_dan_perawat(): void
    {
        $this->actingAs($this->pengguna('admin'));
        $spesialis = Penyakit::create(['nama_penyakit' => 'Anak']);
        $shift = Shift::create(['nama_shift' => 'Pagi']);

        $this->post('/dokter', ['nama_dokter' => 'dr. Uji', 'alamat_dokter' => 'Jalan', 'spesialisasi_dokter_id' => $spesialis->id])->assertRedirect('/dokter');
        $this->post('/perawat', ['nama_perawat' => 'Perawat Uji', 'alamat_perawat' => 'Jalan', 'jam_jaga' => $shift->id])->assertRedirect('/perawat');
        $this->get('/dokter')->assertSee('Anak');
        $this->get('/perawat/'.Perawat::value('id').'/edit')->assertOk();
        $this->delete('/spesialisasi/'.$spesialis->id)->assertStatus(409);

        // PUT API dokter dulu menulis kolom yang tidak ada di tabel dokter.
        $token = $this->pengguna('admin')->createToken('uji')->plainTextToken;
        $this->withToken($token)->putJson('/api/dokter/'.Dokter::value('id'), ['nama_dokter' => 'dr. Ganti'])->assertOk()
            ->assertJsonPath('data.nama_dokter', 'dr. Ganti');
        $this->withToken($token)->putJson('/api/dokter/999', ['nama_dokter' => 'x'])->assertStatus(400);
    }

    public function test_detail_menampilkan_baris_yang_diminta(): void
    {
        $perawat = Perawat::create(['nama_perawat' => 'P', 'alamat_perawat' => 'J', 'jam_jaga' => 1]);
        $satu = $this->pasien(['nama_pasien' => 'Pasien Pertama']);
        $dua = $this->pasien(['nama_pasien' => 'Pasien Kedua']);
        Bayar::create(['id_pasien' => $satu->id, 'id_perawat' => $perawat->id, 'jumlah_harga' => 1000]);
        $bayar = Bayar::create(['id_pasien' => $dua->id, 'id_perawat' => $perawat->id, 'jumlah_harga' => 2000]);
        $ruang = Ruang::create(['nama_ruang' => 'R1', 'nama_gedung' => 'A']);
        $ruang2 = Ruang::create(['nama_ruang' => 'R2', 'nama_gedung' => 'A']);
        Inap::create(['id_pasien' => $satu->id, 'id_ruang' => $ruang->id]);
        $inap = Inap::create(['id_pasien' => $dua->id, 'id_ruang' => $ruang2->id]);
        $this->actingAs($this->pengguna('admin'));

        $this->get("/bayar/{$bayar->id}")->assertSee('Pasien Kedua')->assertDontSee('Pasien Pertama')->assertSee('Rp 2.000');
        $this->get("/inap/{$inap->id}")->assertSee('Pasien Kedua')->assertDontSee('Pasien Pertama');
        $this->get('/dash')->assertOk()->assertSee('Rp 3.000');
    }

    public function test_rawat_inap_menjaga_status_ruang_dan_pasien(): void
    {
        $satu = $this->pasien();
        $dua = $this->pasien();
        $a = Ruang::create(['nama_ruang' => 'A1', 'nama_gedung' => 'A']);
        $b = Ruang::create(['nama_ruang' => 'B1', 'nama_gedung' => 'B']);
        $this->actingAs($this->pengguna('petugas'));

        $this->post('/inap', ['id_pasien' => $satu->id, 'id_ruang' => $a->id])->assertRedirect('/inap');
        $this->post('/inap', ['id_pasien' => $dua->id, 'id_ruang' => $a->id])->assertSessionHasErrors('id_ruang');
        $this->post('/inap', ['id_pasien' => $satu->id, 'id_ruang' => $b->id])->assertSessionHasErrors('id_pasien');

        $inap = Inap::value('id');
        $this->put("/inap/{$inap}", ['id_pasien' => $satu->id, 'id_ruang' => $b->id])->assertRedirect('/inap');
        $this->assertSame([0, 1], [(int) $a->fresh()->terpakai, (int) $b->fresh()->terpakai]);
        $this->assertSame(1, (int) $satu->fresh()->dirawat);

        $this->delete("/inap/{$inap}")->assertRedirect('/inap');
        $this->assertSame([0, 0], [(int) $b->fresh()->terpakai, (int) $satu->fresh()->dirawat]);
    }

    public function test_halaman_pasien_tetap_tampil_bila_poli_dihapus(): void
    {
        $pasien = $this->pasien();
        Poli::query()->delete();
        $this->actingAs($this->pengguna('admin'));

        $this->get('/pasien')->assertOk()->assertSee('Poli Contoh');
        $this->get("/pasien/{$pasien->id}")->assertOk();
        $this->get("/pasien/{$pasien->id}/edit")->assertOk();
        $this->put("/pasien/{$pasien->id}", $this->isian(['keluhan' => $pasien->keluhan]))->assertSessionHasNoErrors();
        $this->get('/dash')->assertOk();
    }

    public function test_keluaran_tidak_mengeksekusi_html(): void
    {
        $this->pasien(['nama_pasien' => '<script>alert(1)</script>']);

        $this->actingAs($this->pengguna('petugas'))->get('/daftar')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_log_audit_mencatat_pelaku_tanpa_isi(): void
    {
        $petugas = $this->pengguna('petugas');
        $this->actingAs($petugas)->post('/daftar', $this->isian(['nama_pasien' => 'Sebelum']))->assertRedirect('/daftar');
        $id = Pasien::value('id');
        $this->put("/daftar/{$id}", $this->isian(['nama_pasien' => 'Sesudah Rahasia']));
        $this->delete("/daftar/{$id}");

        $log = LogAudit::orderBy('id')->get();
        $this->assertSame(['tambah', 'ubah', 'hapus'], $log->pluck('aksi')->all());
        $this->assertSame([$petugas->id], $log->pluck('user_id')->unique()->all());
        $this->assertSame('nama_pasien', $log[1]->kolom);
        $this->assertStringNotContainsString('Rahasia', $log->toJson());
        $this->actingAs($this->pengguna('admin'))->get('/log-audit')->assertOk()->assertSee($petugas->name);
    }

    public function test_formulir_staf_dan_halaman_pasien_tampil(): void
    {
        $pasien = $this->pasien();
        Ruang::create(['nama_ruang' => 'A1', 'nama_gedung' => 'A']);
        $this->actingAs($this->pengguna('admin'));

        foreach (['/daftar/create', "/daftar/{$pasien->id}", "/daftar/{$pasien->id}/edit", '/pasien/create', '/pasien?q=Karangan',
            '/inap/create', '/bayar/create', '/bayar', '/inap', '/register', '/dokter/create', '/perawat/create'] as $path) {
            $this->get($path)->assertOk();
        }
    }
}

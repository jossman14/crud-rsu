<?php

namespace Tests;

use App\Dokter;
use App\Pasien;
use App\Penyakit;
use App\Poli;
use App\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(Authenticatable $user, $guard = null)
    {
        // Ganti pengguna = sesi baru, seperti di peramban; kalau tidak, AuthenticateSession mengeluarkannya.
        $this->flushSession();

        return parent::actingAs($user, $guard);
    }

    protected function pengguna(?string $peran = 'admin'): User
    {
        static $urut = 0;
        $urut++;
        $user = User::create(['name' => "Staf Uji {$urut}", 'email' => "staf{$urut}@example.test", 'password' => 'sandi-uji-panjang']);
        if ($peran) {
            $user->assignRole($peran);
        }

        return $user;
    }

    /** @return array<string, mixed> Isian pendaftaran yang sah dengan data karangan. */
    protected function isian(array $ganti = []): array
    {
        $penyakit = Penyakit::firstOrCreate(['nama_penyakit' => 'Umum']);
        $poli = Poli::firstOrCreate(['nama_poli' => 'Poli Contoh']);
        $dokter = Dokter::firstOrCreate(
            ['nama_dokter' => 'dr. Contoh'],
            ['alamat_dokter' => 'Jalan Contoh', 'spesialisasi_dokter_id' => $penyakit->id],
        );

        return $ganti + [
            'nama_pasien' => 'Pasien Karangan',
            'tgl_lahir' => '1990-01-01',
            'jenis_kelamin' => 'wanita',
            'alamat_pasien' => 'Jalan Rekaan 1',
            'no_hp' => '0000-1111-2222',
            'tgl_periksa' => today()->toDateString(),
            'keluhan' => $poli->id,
            'id_dokter' => $dokter->id,
            'jenis_penjamin' => 'umum',
        ];
    }

    protected function pasien(array $ganti = []): Pasien
    {
        return (new Pasien($this->isian($ganti)))->simpanDenganNomor();
    }
}

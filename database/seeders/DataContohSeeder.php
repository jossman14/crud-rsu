<?php

namespace Database\Seeders;

use App\Dokter;
use App\Pasien;
use App\Penyakit;
use App\Perawat;
use App\Poli;
use App\Ruang;
use App\Shift;
use Illuminate\Database\Seeder;

/**
 * Data karangan untuk mencoba aplikasi di mesin lokal. Tidak membuat akun apa pun.
 * php artisan db:seed --class=DataContohSeeder
 */
class DataContohSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->isProduction(), 403, 'Data contoh tidak untuk produksi.');

        $spesialisasi = collect(['Umum', 'Anak', 'Gigi'])->map(fn ($n) => Penyakit::create(['nama_penyakit' => $n]));
        $poli = collect(['Poli Umum', 'Poli Anak', 'Poli Gigi'])->map(fn ($n) => Poli::create(['nama_poli' => $n]));
        $dokter = $spesialisasi->map(fn ($s, $i) => Dokter::create([
            'nama_dokter' => 'dr. Contoh '.['Satu', 'Dua', 'Tiga'][$i],
            'alamat_dokter' => 'Jalan Contoh '.($i + 1),
            'spesialisasi_dokter_id' => $s->id,
        ]));
        $shift = collect(['Pagi', 'Siang', 'Malam'])->map(fn ($n) => Shift::create(['nama_shift' => $n]));
        $shift->each(fn ($s, $i) => Perawat::create([
            'nama_perawat' => 'Perawat Contoh '.($i + 1), 'alamat_perawat' => 'Jalan Contoh', 'jam_jaga' => $s->id,
        ]));
        foreach (['Melati 1', 'Melati 2', 'Anggrek 1'] as $ruang) {
            Ruang::create(['nama_ruang' => $ruang, 'nama_gedung' => str_starts_with($ruang, 'M') ? 'Gedung A' : 'Gedung B']);
        }

        foreach (range(1, 7) as $i) {
            $pasien = new Pasien([
                'nama_pasien' => "Pasien Contoh {$i}",
                'alamat_pasien' => "Jalan Karangan {$i}, Kota Contoh",
                'tgl_lahir' => sprintf('19%02d-01-15', 70 + $i),
                'jenis_kelamin' => $i % 2 ? 'wanita' : 'pria',
                'no_hp' => '0000-0000-000'.$i,
                'tgl_periksa' => today()->toDateString(),
                'keluhan' => $poli[$i % 3]->id,
                'id_dokter' => $dokter[$i % 3]->id,
                'jenis_penjamin' => $i % 3 ? 'umum' : 'bpjs',
            ]);
            $pasien->dicek = $i <= 2;
            $pasien->simpanDenganNomor();
        }
    }
}

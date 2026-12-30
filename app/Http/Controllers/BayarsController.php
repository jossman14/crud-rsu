<?php

namespace App\Http\Controllers;

use App\Bayar;
use App\Pasien;
use App\Perawat;
use Illuminate\Database\Eloquent\Model;

class BayarsController extends DataController
{
    protected string $model = Bayar::class;

    protected string $rute = 'bayar';

    protected string $judul = 'Pembayaran';

    protected array $relasi = ['pasien', 'perawat'];

    protected function kolom(?Model $data = null): array
    {
        return [
            'id_pasien' => [
                'label' => 'Pasien', 'jenis' => 'select',
                'opsi' => fn () => Pasien::latest('id')->get()
                    ->when($data?->pasien, fn ($daftar) => $daftar->push($data->pasien)->unique('id'))
                    ->mapWithKeys(fn ($p) => [$p->id => "{$p->nama_pasien} (periksa {$p->tgl_periksa})"])->all(),
                'tampil' => fn ($b) => $b->pasien?->nama_pasien,
                'aturan' => self::rujukan($data, 'id_pasien', 'pasien'),
            ],
            'id_perawat' => [
                'label' => 'Perawat', 'jenis' => 'select',
                'opsi' => fn () => Perawat::orderBy('nama_perawat')->get()
                    ->when($data?->perawat, fn ($daftar) => $daftar->push($data->perawat)->unique('id'))
                    ->pluck('nama_perawat', 'id')->all(),
                'tampil' => fn ($b) => $b->perawat?->nama_perawat,
                'aturan' => self::rujukan($data, 'id_perawat', 'perawat'),
            ],
            'jumlah_harga' => [
                'label' => 'Jumlah (Rp)', 'jenis' => 'number', 'isian' => ['min' => 0, 'step' => 1, 'inputmode' => 'numeric'],
                'tampil' => fn ($b) => 'Rp '.number_format((int) $b->jumlah_harga, 0, ',', '.'),
                'aturan' => ['required', 'integer', 'min:0', 'max:100000000000'],
            ],
        ];
    }
}

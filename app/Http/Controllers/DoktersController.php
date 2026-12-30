<?php

namespace App\Http\Controllers;

use App\Dokter;
use App\Penyakit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class DoktersController extends DataController
{
    protected string $model = Dokter::class;

    protected string $rute = 'dokter';

    protected string $judul = 'Dokter';

    protected array $cari = ['nama_dokter'];

    protected array $relasi = ['penyakit'];

    protected function kolom(?Model $data = null): array
    {
        return [
            'nama_dokter' => ['label' => 'Nama', 'aturan' => ['required', 'string', 'max:100']],
            'spesialisasi_dokter_id' => [
                'label' => 'Spesialisasi', 'jenis' => 'select',
                'opsi' => Penyakit::orderBy('nama_penyakit')->pluck('nama_penyakit', 'id')->all(),
                'tampil' => fn ($d) => $d->penyakit?->nama_penyakit,
                'aturan' => ['required', Rule::exists('penyakit', 'id')],
            ],
            'alamat_dokter' => ['label' => 'Alamat', 'rahasia' => true, 'aturan' => ['required', 'string', 'max:255']],
        ];
    }
}

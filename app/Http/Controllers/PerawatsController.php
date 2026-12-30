<?php

namespace App\Http\Controllers;

use App\Perawat;
use App\Shift;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PerawatsController extends DataController
{
    protected string $model = Perawat::class;

    protected string $rute = 'perawat';

    protected string $judul = 'Perawat';

    protected array $cari = ['nama_perawat'];

    protected array $relasi = ['shift'];

    protected function kolom(?Model $data = null): array
    {
        return [
            'nama_perawat' => ['label' => 'Nama', 'aturan' => ['required', 'string', 'max:100']],
            'jam_jaga' => [
                'label' => 'Shift', 'jenis' => 'select',
                'opsi' => Shift::orderBy('nama_shift')->pluck('nama_shift', 'id')->all(),
                'tampil' => fn ($p) => $p->shift?->nama_shift,
                'aturan' => ['required', Rule::exists('shift', 'id')->withoutTrashed()],
            ],
            'alamat_perawat' => ['label' => 'Alamat', 'rahasia' => true, 'aturan' => ['required', 'string', 'max:255']],
        ];
    }
}

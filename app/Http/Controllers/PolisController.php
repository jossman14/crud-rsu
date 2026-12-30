<?php

namespace App\Http\Controllers;

use App\Poli;
use Illuminate\Database\Eloquent\Model;

class PolisController extends DataController
{
    protected string $model = Poli::class;

    protected string $rute = 'poli';

    protected string $judul = 'Poliklinik';

    protected array $cari = ['nama_poli'];

    protected function kolom(?Model $data = null): array
    {
        return ['nama_poli' => ['label' => 'Nama poliklinik', 'aturan' => ['required', 'string', 'max:100']]];
    }
}

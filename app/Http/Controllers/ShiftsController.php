<?php

namespace App\Http\Controllers;

use App\Shift;
use Illuminate\Database\Eloquent\Model;

class ShiftsController extends DataController
{
    protected string $model = Shift::class;

    protected string $rute = 'shift';

    protected string $judul = 'Shift';

    protected array $cari = ['nama_shift'];

    protected function kolom(?Model $data = null): array
    {
        return ['nama_shift' => ['label' => 'Nama shift', 'aturan' => ['required', 'string', 'max:100']]];
    }
}

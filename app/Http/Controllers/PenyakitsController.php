<?php

namespace App\Http\Controllers;

use App\Penyakit;
use Illuminate\Database\Eloquent\Model;

class PenyakitsController extends DataController
{
    protected string $model = Penyakit::class;

    protected string $rute = 'spesialisasi';

    protected string $judul = 'Spesialisasi';

    protected array $cari = ['nama_penyakit'];

    protected function kolom(?Model $data = null): array
    {
        return ['nama_penyakit' => ['label' => 'Nama spesialisasi', 'aturan' => ['required', 'string', 'max:100']]];
    }

    protected function hapus(Model $data): void
    {
        // Tabel ini tidak punya soft delete; jangan tinggalkan dokter tanpa rujukan.
        abort_if($data->dokter()->withTrashed()->exists(), 409, 'Spesialisasi masih dipakai data dokter.');

        parent::hapus($data);
    }
}

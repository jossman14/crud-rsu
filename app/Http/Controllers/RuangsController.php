<?php

namespace App\Http\Controllers;

use App\Inap;
use App\Ruang;
use Illuminate\Database\Eloquent\Model;

class RuangsController extends DataController
{
    protected string $model = Ruang::class;

    protected string $rute = 'ruang';

    protected string $judul = 'Ruang';

    protected array $cari = ['nama_ruang', 'nama_gedung'];

    protected function kolom(?Model $data = null): array
    {
        return [
            'nama_ruang' => ['label' => 'Nama ruang', 'aturan' => ['required', 'string', 'max:100']],
            'nama_gedung' => ['label' => 'Gedung', 'aturan' => ['required', 'string', 'max:100']],
            'terpakai' => ['label' => 'Status', 'baca' => true, 'tampil' => fn ($r) => $r->terpakai ? 'Terisi' : 'Kosong'],
        ];
    }

    protected function hapus(Model $data): void
    {
        abort_if(Inap::where('id_ruang', $data->id)->exists(), 409, 'Ruang masih dipakai rawat inap.');

        parent::hapus($data);
    }
}

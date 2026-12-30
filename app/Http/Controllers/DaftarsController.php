<?php

namespace App\Http\Controllers;

use App\Pasien;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/** Antrean hari ini. Baris yang diolah sama dengan data pasien. */
class DaftarsController extends PasiensController
{
    protected string $rute = 'daftar';

    protected string $judul = 'Pendaftaran';

    public function index(Request $request)
    {
        return $this->antrean('semua');
    }

    public function aktif()
    {
        return $this->antrean('aktif');
    }

    public function selesai()
    {
        return $this->antrean('selesai');
    }

    public function lanjut(string $daftar_aktif)
    {
        $pasien = Pasien::findOrFail($daftar_aktif);
        $pasien->dicek = 1;
        $pasien->save();

        return redirect('/daftar_aktif')->with('hasil', "Antrean nomor {$pasien->no_urut} selesai dilayani.");
    }

    protected function hapus(Model $data): void
    {
        abort_if((bool) $data->dicek, 409, 'Pendaftaran yang sudah dilayani tidak bisa dibatalkan.');

        parent::hapus($data);
    }

    private function antrean(string $tab)
    {
        $semua = Pasien::with('poli', 'dokter')->antrean()->get();
        [$selesai, $menunggu] = $semua->partition(fn ($p) => (bool) $p->dicek);

        return view('daftar.antrean', [
            'tab' => $tab,
            'daftar' => match ($tab) {
                'aktif' => $menunggu,
                'selesai' => $selesai,
                default => $semua,
            },
            'sekarang' => $menunggu->first(),
            'total' => $semua->count(),
            'sisa' => $menunggu->count(),
        ]);
    }
}

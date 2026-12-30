<?php

namespace App\Http\Controllers;

use App\Dokter;
use App\Pasien;
use App\Poli;
use Illuminate\Http\Request;

/** Halaman tanpa masuk: papan antrean dan pendaftaran mandiri. */
class PublikController extends Controller
{
    public const HARI_KE_DEPAN = 30;

    public function umum()
    {
        return view('daftar.pendaftaran', [
            'antrean' => $this->papan(),
            'poli' => Poli::orderBy('nama_poli')->pluck('nama_poli', 'id'),
            'dokter' => Dokter::orderBy('nama_dokter')->pluck('nama_dokter', 'id'),
        ]);
    }

    public function buat(Request $request)
    {
        $batas = today()->addDays(self::HARI_KE_DEPAN)->toDateString();
        $isi = $request->validate(PasiensController::aturanPasien(['after_or_equal:today', "before_or_equal:{$batas}"]));

        $pasien = (new Pasien($isi))->simpanDenganNomor();
        $request->session()->put('tiket', $pasien->id);

        return redirect('/hasilDaftar');
    }

    public function hasil(Request $request)
    {
        // Hanya tiket milik sesi ini; tidak ada id di URL.
        $pasien = Pasien::with('poli', 'dokter')->find($request->session()->get('tiket'));

        return $pasien ? view('daftar.hasilDaftar', ['pasien' => $pasien]) : redirect('/');
    }

    /** Hanya nomor, poli, dan status. Data diri tidak pernah keluar dari basis data. */
    private function papan()
    {
        $baris = Pasien::query()->antrean()->with('poli:id,nama_poli')
            ->get(['id', 'no_urut', 'keluhan', 'dicek']);

        $dilayani = $baris->first(fn ($p) => ! $p->dicek)?->id;

        return $baris->map(fn ($p) => (object) [
            'nomor' => $p->no_urut,
            'poli' => $p->poli?->nama_poli,
            'status' => $p->dicek ? 'selesai' : ($p->id === $dilayani ? 'dilayani' : 'menunggu'),
        ]);
    }
}

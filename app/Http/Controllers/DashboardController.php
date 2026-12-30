<?php

namespace App\Http\Controllers;

use App\Bayar;
use App\Dokter;
use App\Inap;
use App\Pasien;
use App\Perawat;
use App\Ruang;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function index()
    {
        $hariIni = Pasien::query()->antrean()->with('poli:id,nama_poli', 'dokter:id,nama_dokter')
            ->get(['id', 'keluhan', 'id_dokter', 'dicek']);

        // Hanya angka rekap; tidak ada data per pasien di halaman ini.
        return view('dash.index', [
            'angka' => [
                'Antrean hari ini' => $hariIni->count(),
                'Masih menunggu' => $hariIni->reject(fn ($p) => $p->dicek)->count(),
                'Total pasien' => Pasien::count(),
                'Dirawat inap' => Inap::count(),
                'Dokter' => Dokter::count(),
                'Perawat' => Perawat::count(),
            ],
            'poli' => $hariIni->countBy(fn ($p) => $p->poli?->nama_poli ?? 'Tanpa poli')->sortDesc(),
            'dokter' => $hariIni->countBy(fn ($p) => $p->dokter?->nama_dokter ?? 'Tanpa dokter')->sortDesc(),
            'gedung' => Ruang::all()->countBy('nama_gedung')->sortDesc(),
            'pendapatan' => Gate::allows('bayar') ? (int) Bayar::sum('jumlah_harga') : null,
        ]);
    }
}

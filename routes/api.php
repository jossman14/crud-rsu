<?php

use App\Http\Controllers\BayarsController;
use App\Http\Controllers\DaftarsController;
use App\Http\Controllers\DoktersController;
use App\Http\Controllers\InapsController;
use App\Http\Controllers\PasiensController;
use App\Http\Controllers\PerawatsController;
use App\Http\Controllers\RuangsController;
use App\Http\Controllers\ShiftsController;
use Illuminate\Support\Facades\Route;

/*
| Semua rute API memerlukan token (php artisan api:token) dan mengikuti hak peran pemiliknya.
| path => [controller, hak lihat, hak tambah, hak ubah, hak hapus]
*/
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    $master = ['staf', 'master.kelola', 'master.kelola', 'master.kelola'];

    foreach ([
        'data' => [PasiensController::class, 'pasien.lihat', 'antrean.daftar', 'pasien.ubah', 'pasien.hapus'],
        'daftar' => [DaftarsController::class, 'pasien.lihat', 'antrean.daftar', 'pasien.ubah', 'antrean.daftar'],
        'dokter' => [DoktersController::class, ...$master],
        'perawat' => [PerawatsController::class, ...$master],
        'ruang' => [RuangsController::class, ...$master],
        'shift' => [ShiftsController::class, ...$master],
        'inap' => [InapsController::class, 'inap', 'inap', 'inap', 'inap'],
        'bayar' => [BayarsController::class, 'bayar', 'bayar', 'bayar', 'bayar'],
    ] as $path => [$controller, $lihat, $tambah, $ubah, $hapus]) {
        Route::get($path, [$controller, 'get'])->middleware("can:$lihat");
        Route::get("$path/{id}", [$controller, 'getById'])->middleware("can:$lihat");
        Route::post($path, [$controller, 'post'])->middleware("can:$tambah");
        Route::put("$path/{id}", [$controller, 'put'])->middleware("can:$ubah");
        Route::delete("$path/{id}", [$controller, 'delete'])->middleware("can:$hapus");
    }
});

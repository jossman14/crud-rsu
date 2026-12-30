<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BayarsController;
use App\Http\Controllers\DaftarsController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DoktersController;
use App\Http\Controllers\InapsController;
use App\Http\Controllers\PasiensController;
use App\Http\Controllers\PenyakitsController;
use App\Http\Controllers\PerawatsController;
use App\Http\Controllers\PolisController;
use App\Http\Controllers\PublikController;
use App\Http\Controllers\RuangsController;
use App\Http\Controllers\ShiftsController;
use App\LogAudit;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublikController::class, 'umum']);
Route::post('/pendaftaran', [PublikController::class, 'buat'])->middleware('throttle:10,1');
Route::match(['get', 'post'], '/hasilDaftar', [PublikController::class, 'hasil']);

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'formLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('password/reset', [AuthController::class, 'formLupa'])->name('password.request');
    Route::post('password/email', [AuthController::class, 'kirimTautan'])->middleware('throttle:3,1')->name('password.email');
    Route::get('password/reset/{token}', [AuthController::class, 'formReset'])->name('password.reset');
    Route::post('password/reset', [AuthController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('can:akun')->group(function () {
        Route::get('register', [AuthController::class, 'formRegister'])->name('register');
        Route::post('register', [AuthController::class, 'register']);
        Route::get('log-audit', fn () => view('log-audit', ['log' => LogAudit::with('user')->latest('id')->paginate(50)]))->name('log-audit');
    });

    Route::middleware('can:staf')->group(function () {
        Route::get('dash', [DashboardController::class, 'index']);
        Route::get('home', [DashboardController::class, 'index']);
    });

    // Data induk: semua staf boleh melihat, hanya admin yang mengelola.
    foreach ([
        'dokter' => DoktersController::class,
        'perawat' => PerawatsController::class,
        'ruang' => RuangsController::class,
        'shift' => ShiftsController::class,
        'spesialisasi' => PenyakitsController::class,
        'poli' => PolisController::class,
    ] as $nama => $controller) {
        Route::resource($nama, $controller)
            ->middlewareFor(['index', 'show'], 'can:staf')
            ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'can:master.kelola');
    }

    Route::resource('pasien', PasiensController::class)
        ->middlewareFor(['index', 'show'], 'can:pasien.lihat')
        ->middlewareFor(['create', 'store'], 'can:antrean.daftar')
        ->middlewareFor(['edit', 'update'], 'can:pasien.ubah')
        ->middlewareFor('destroy', 'can:pasien.hapus');

    Route::resource('daftar', DaftarsController::class)
        ->middlewareFor(['index', 'show'], 'can:pasien.lihat')
        ->middlewareFor(['create', 'store', 'destroy'], 'can:antrean.daftar')
        ->middlewareFor(['edit', 'update'], 'can:pasien.ubah');

    Route::middleware('can:pasien.lihat')->group(function () {
        Route::get('daftar_aktif', [DaftarsController::class, 'aktif']);
        Route::get('daftar_selesai', [DaftarsController::class, 'selesai']);
        Route::patch('daftar_aktif/{daftar_aktif}', [DaftarsController::class, 'lanjut']);
    });

    Route::resource('inap', InapsController::class)->middleware('can:inap');
    Route::resource('bayar', BayarsController::class)->middleware('can:bayar');
});

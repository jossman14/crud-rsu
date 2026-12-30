<?php

namespace App\Providers;

use App\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Satu-satunya tempat pembagian hak per peran. */
    public const AKSES = [
        'staf' => ['admin', 'petugas', 'medis', 'kasir'],
        'akun' => ['admin'],
        'master.kelola' => ['admin'],
        'pasien.lihat' => ['admin', 'petugas', 'medis'],
        'pasien.ubah' => ['admin', 'petugas', 'medis'],
        'pasien.hapus' => ['admin'],
        'antrean.daftar' => ['admin', 'petugas'],
        'rekam' => ['admin', 'medis'],
        'inap' => ['admin', 'petugas', 'medis'],
        'bayar' => ['admin', 'kasir'],
    ];

    public function boot(): void
    {
        foreach (self::AKSES as $hak => $peran) {
            Gate::define($hak, fn (User $user) => $user->hasAnyRole($peran));
        }

        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        Paginator::defaultView('pagination');

        // Tautan di email dibangun dari APP_URL, bukan dari header Host kiriman peminta.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(config('app.url'), '/')
            ."/password/reset/{$token}?email=".urlencode($user->email));
    }
}

<?php

use App\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

// Tidak ada akun bawaan: akun pertama dibuat lewat perintah ini di server.
$mintaSandi = function ($perintah): ?string {
    $sandi = (string) $perintah->secret('Sandi (minimal 10 karakter)');
    $ulang = (string) $perintah->secret('Ulangi sandi');

    if ($sandi !== $ulang || Validator::make(['s' => $sandi], ['s' => [Password::min(10)]])->fails()) {
        $perintah->error('Sandi tidak sama atau kurang dari 10 karakter.');

        return null;
    }

    return $sandi;
};

$cariAkun = function ($perintah, string $email): ?User {
    $user = User::where('email', $email)->first();
    $user || $perintah->error('Akun tidak ditemukan.');

    return $user;
};

$peranSah = function ($perintah, string $peran): bool {
    $sah = array_key_exists($peran, User::PERAN);
    $sah || $perintah->error('Peran harus salah satu dari: '.implode(', ', array_keys(User::PERAN)));

    return $sah;
};

Artisan::command('akun:buat {email} {--nama=} {--peran=admin}', function () use ($mintaSandi, $peranSah) {
    $email = $this->argument('email');

    if (! $peranSah($this, $this->option('peran'))) {
        return 1;
    }
    if (Validator::make(['email' => $email], ['email' => ['email', 'unique:users']])->fails()) {
        $this->error('Email tidak sah atau sudah terdaftar.');

        return 1;
    }
    if (! $sandi = $mintaSandi($this)) {
        return 1;
    }

    User::create(['name' => $this->option('nama') ?: $email, 'email' => $email, 'password' => $sandi])
        ->assignRole($this->option('peran'));
    $this->info('Akun dibuat.');

    return 0;
})->purpose('Buat akun staf');

Artisan::command('akun:peran {email} {peran}', function () use ($cariAkun, $peranSah) {
    $peran = $this->argument('peran');

    if (($peran !== 'tanpa' && ! $peranSah($this, $peran)) || ! $user = $cariAkun($this, $this->argument('email'))) {
        return 1;
    }

    if ($peran === 'tanpa') {
        $user->syncRoles([]);
        $user->tokens()->delete();
        $this->info('Akses dan token akun dicabut.');
    } else {
        $user->syncRoles([$peran]);
        $this->info('Peran diubah.');
    }

    return 0;
})->purpose('Ganti peran akun ("tanpa" mencabut akses)');

Artisan::command('akun:sandi {email}', function () use ($cariAkun, $mintaSandi) {
    if (! ($user = $cariAkun($this, $this->argument('email'))) || ! $sandi = $mintaSandi($this)) {
        return 1;
    }

    $user->forceFill(['password' => $sandi, 'remember_token' => null])->save();
    $user->tokens()->delete();
    $this->info('Sandi diganti dan semua token API akun ini dicabut.');

    return 0;
})->purpose('Ganti sandi akun');

Artisan::command('api:token {email} {--hari=30}', function () use ($cariAkun) {
    if (! $user = $cariAkun($this, $this->argument('email'))) {
        return 1;
    }

    $hari = max(1, min(365, (int) $this->option('hari')));
    $token = $user->createToken('api', ['*'], now()->addDays($hari));
    $this->line($token->plainTextToken);
    $this->info("Berlaku {$hari} hari. Token hanya ditampilkan sekali.");

    return 0;
})->purpose('Terbitkan token API untuk satu akun');

Artisan::command('api:cabut {email}', function () use ($cariAkun) {
    if (! $user = $cariAkun($this, $this->argument('email'))) {
        return 1;
    }

    $this->info($user->tokens()->delete().' token dicabut.');

    return 0;
})->purpose('Cabut semua token API satu akun');

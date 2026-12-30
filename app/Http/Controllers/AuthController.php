<?php

namespace App\Http\Controllers;

use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as AturanSandi;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** Sandi yang pernah ditulis di seeder publik repo ini. Selalu ditolak. */
    private const SANDI_BAWAAN = ['123456789', 'secret'];

    public function formLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $isi = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $kunci = 'masuk:'.Str::lower($isi['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($kunci)]),
            ]);
        }

        if (in_array($isi['password'], self::SANDI_BAWAAN, true)) {
            RateLimiter::hit($kunci);
            throw ValidationException::withMessages([
                'email' => 'Sandi bawaan tidak boleh dipakai. Minta admin server menjalankan "php artisan akun:sandi".',
            ]);
        }

        if (! Auth::attempt($isi, $request->boolean('remember'))) {
            RateLimiter::hit($kunci);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($kunci);
        $request->session()->regenerate();

        return redirect()->intended('/dash');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }

    /** Dulu pendaftaran akun terbuka; sekarang hanya admin yang menambah akun. */
    public function formRegister()
    {
        return view('auth.register', ['akun' => User::with('roles')->orderBy('name')->get()]);
    }

    public function register(Request $request)
    {
        $isi = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')],
            'password' => ['required', 'confirmed', AturanSandi::min(10)],
            'peran' => ['required', Rule::in(array_keys(User::PERAN))],
        ]);

        User::create($isi)->assignRole($isi['peran']);

        return redirect()->route('register')->with('hasil', 'Akun berhasil dibuat.');
    }

    public function formLupa()
    {
        return view('auth.passwords.email');
    }

    public function kirimTautan(Request $request)
    {
        Password::sendResetLink($request->validate(['email' => ['required', 'email']]));

        // Jawaban sama untuk email terdaftar maupun tidak.
        return back()->with('hasil', 'Bila email terdaftar, tautan atur ulang sudah dikirim.');
    }

    public function formReset(Request $request, string $token)
    {
        return view('auth.passwords.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $isi = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', AturanSandi::min(10)],
        ]);

        $status = Password::reset($isi, function (User $user, string $sandi) {
            $user->forceFill(['password' => $sandi, 'remember_token' => Str::random(60)])->save();
            $user->tokens()->delete();
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect('/login')->with('hasil', 'Sandi berhasil diubah. Silakan masuk.');
    }
}

<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PerintahTest extends TestCase
{
    use RefreshDatabase;

    public function test_akun_pertama_dibuat_lewat_perintah(): void
    {
        $this->assertSame(0, User::count());

        $this->artisan('akun:buat admin@example.test')
            ->expectsQuestion('Sandi (minimal 10 karakter)', 'sandi-uji-panjang')
            ->expectsQuestion('Ulangi sandi', 'sandi-uji-panjang')
            ->assertSuccessful();

        $this->assertTrue(User::sole()->hasRole('admin'));
    }

    public function test_perintah_menolak_sandi_pendek_dan_peran_asing(): void
    {
        $this->artisan('akun:buat a@example.test')
            ->expectsQuestion('Sandi (minimal 10 karakter)', 'pendek')
            ->expectsQuestion('Ulangi sandi', 'pendek')
            ->assertFailed();
        $this->artisan('akun:buat a@example.test --peran=ceo')->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_token_terbit_dan_dicabut(): void
    {
        $user = $this->pengguna('admin');

        $this->artisan("api:token {$user->email} --hari=7")->assertSuccessful();
        $this->assertTrue($user->tokens()->sole()->expires_at->isFuture());
        $this->artisan("api:cabut {$user->email}")->assertSuccessful();
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_akses_akun_bisa_dicabut(): void
    {
        $user = $this->pengguna('petugas');
        $user->createToken('uji');

        $this->artisan("akun:peran {$user->email} tanpa")->assertSuccessful();
        $this->assertSame([0, 0], [$user->roles()->count(), $user->tokens()->count()]);
    }

    public function test_tautan_atur_ulang_tidak_mengikuti_header_host(): void
    {
        Notification::fake();
        config(['app.url' => 'https://antrean.example.test']);
        $user = $this->pengguna('petugas');

        $this->post('http://jahat.example.invalid/password/email', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $n) => str_starts_with(
            $n->toMail($user)->actionUrl, 'https://antrean.example.test/password/reset/'));
    }

    public function test_sesi_lama_keluar_setelah_sandi_diganti(): void
    {
        $user = $this->pengguna('petugas');
        $this->post('/login', ['email' => $user->email, 'password' => 'sandi-uji-panjang'])->assertRedirect('/dash');
        $this->get('/dash')->assertOk();

        $user->forceFill(['password' => 'sandi-lain-panjang'])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/dash')->assertRedirect('/login');
    }

    public function test_atur_ulang_sandi(): void
    {
        $user = $this->pengguna('petugas');
        $user->createToken('uji');

        $this->get('/password/reset')->assertOk();
        $this->post('/password/email', ['email' => 'tidak-ada@example.test'])->assertSessionHas('hasil');
        $this->post('/password/email', ['email' => $user->email])->assertSessionHas('hasil');

        $token = Password::createToken($user);
        $this->get("/password/reset/{$token}?email={$user->email}")->assertOk();
        $this->post('/password/reset', [
            'token' => $token, 'email' => $user->email,
            'password' => 'sandi-baru-panjang', 'password_confirmation' => 'sandi-baru-panjang',
        ])->assertRedirect('/login');

        $this->assertSame(0, $user->tokens()->count());
        $this->post('/login', ['email' => $user->email, 'password' => 'sandi-baru-panjang'])->assertRedirect('/dash');
    }
}

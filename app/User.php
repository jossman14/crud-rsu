<?php

namespace App;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

// Tetap di namespace App: kolom model_type pada basis data lama berisi "App\User".
class User extends Authenticatable
{
    use HasApiTokens, HasRoles, Notifiable;

    public const PERAN = [
        'admin' => 'Admin',
        'petugas' => 'Petugas pendaftaran',
        'medis' => 'Tenaga medis',
        'kasir' => 'Kasir',
    ];

    protected $guard_name = 'web';

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Basis data lama bisa punya tabel peran versi buatan sendiri; lengkapi agar cocok dengan spatie. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['roles', 'permissions'] as $tabel) {
            if (! Schema::hasTable($tabel)) {
                Schema::create($tabel, function (Blueprint $t) {
                    $t->id();
                    $t->string('name');
                    $t->string('guard_name');
                    $t->timestamps();
                });
            } elseif (! Schema::hasColumn($tabel, 'guard_name')) {
                Schema::table($tabel, fn (Blueprint $t) => $t->string('guard_name')->default('web'));
            }
        }

        foreach (['model_has_roles' => 'role_id', 'model_has_permissions' => 'permission_id'] as $tabel => $kunci) {
            if (! Schema::hasTable($tabel)) {
                Schema::create($tabel, function (Blueprint $t) use ($kunci) {
                    $t->unsignedBigInteger($kunci);
                    $t->string('model_type');
                    $t->unsignedBigInteger('model_id');
                    $t->primary([$kunci, 'model_id', 'model_type']);
                });
            }
        }

        if (! Schema::hasTable('role_has_permissions')) {
            Schema::create('role_has_permissions', function (Blueprint $t) {
                $t->unsignedBigInteger('permission_id');
                $t->unsignedBigInteger('role_id');
                $t->primary(['permission_id', 'role_id']);
            });
        }

        // Peran "user" lama sengaja tidak dipetakan: dulu siapa pun bisa mendaftar sendiri.
        foreach (['admin', 'petugas', 'medis', 'kasir'] as $nama) {
            if (! DB::table('roles')->where(['name' => $nama, 'guard_name' => 'web'])->exists()) {
                DB::table('roles')->insert(['name' => $nama, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void {}
};

<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrasiTest extends TestCase
{
    // DDL di MySQL/MariaDB tidak ikut di-rollback; minta tes berikutnya membuat ulang skema.
    protected function tearDown(): void
    {
        RefreshDatabaseState::$migrated = false;
        parent::tearDown();
    }

    /** Basis data lama: migrasi 2020 + kolom yang ditambah manual + data dengan nomor kembar. */
    public function test_peningkatan_basis_data_lama_tidak_mengubah_data(): void
    {
        $lama = array_map(fn ($f) => 'database/migrations/'.basename($f), glob(database_path('migrations/20[12][04]_*.php')));
        Artisan::call('migrate:fresh', ['--path' => $lama]);

        Schema::table('pasien', function (Blueprint $t) {
            foreach (['jenis_penjamin', 'obat', 'jenis_kelamin', 'no_hp', 'tgl_lahir', 'no_urut', 'dicek'] as $kolom) {
                $t->string($kolom)->nullable();
            }
        });
        foreach ([[1, '1'], [2, '1'], [3, '2'], [4, null]] as [$id, $nomor]) {
            DB::table('pasien')->insert(['id' => $id, 'nama_pasien' => "Lama {$id}", 'alamat_pasien' => '-',
                'tgl_periksa' => '2021-01-01', 'keluhan' => '1', 'id_dokter' => '1', 'no_urut' => $nomor]);
        }
        DB::table('dokter')->insert(['nama_dokter' => 'dr. Lama', 'alamat_dokter' => '-', 'spesialisasi_dokter' => '3']);
        $sebelum = DB::table('pasien')->orderBy('id')->get(['id', 'nama_pasien', 'no_urut'])->toJson();

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        $this->assertSame($sebelum, DB::table('pasien')->orderBy('id')->get(['id', 'nama_pasien', 'no_urut'])->toJson());
        $this->assertSame(['2021-01-01#1', null, '2021-01-01#2', null],
            DB::table('pasien')->orderBy('id')->pluck('kunci_antrean')->all());
        $this->assertSame(3, (int) DB::table('dokter')->value('spesialisasi_dokter_id'));
        $this->assertSame(['admin', 'kasir', 'medis', 'petugas'],
            DB::table('roles')->orderBy('name')->pluck('name')->all());
    }
}

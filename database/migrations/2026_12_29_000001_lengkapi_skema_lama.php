<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Kode memakai kolom yang tidak pernah ada di migrasi (ditambahkan manual di basis data lama).
 * Hanya menambah yang belum ada; tidak ada kolom atau baris yang dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['jenis_penjamin', 'obat', 'jenis_kelamin', 'no_hp', 'tgl_lahir'] as $kolom) {
            $this->tambah('pasien', $kolom, fn (Blueprint $t) => $t->string($kolom)->nullable());
        }
        $this->tambah('pasien', 'no_urut', fn (Blueprint $t) => $t->unsignedInteger('no_urut')->nullable());
        $this->tambah('pasien', 'dicek', fn (Blueprint $t) => $t->boolean('dicek')->default(false));
        $this->tambah('pasien', 'dirawat', fn (Blueprint $t) => $t->boolean('dirawat')->default(false));
        $this->tambah('ruang', 'terpakai', fn (Blueprint $t) => $t->boolean('terpakai')->default(false));

        if (! Schema::hasColumn('dokter', 'spesialisasi_dokter_id')) {
            Schema::table('dokter', fn (Blueprint $t) => $t->unsignedBigInteger('spesialisasi_dokter_id')->nullable());

            if (Schema::hasColumn('dokter', 'spesialisasi_dokter')) {
                foreach (DB::table('dokter')->get(['id', 'spesialisasi_dokter']) as $dokter) {
                    if (ctype_digit((string) $dokter->spesialisasi_dokter)) {
                        DB::table('dokter')->where('id', $dokter->id)
                            ->update(['spesialisasi_dokter_id' => $dokter->spesialisasi_dokter]);
                    }
                }
            }
        }

        // Kolom lama yang wajib tetapi tidak lagi diisi aplikasi.
        if (Schema::hasColumn('dokter', 'spesialisasi_dokter')) {
            Schema::table('dokter', fn (Blueprint $t) => $t->string('spesialisasi_dokter')->nullable()->change());
        }
    }

    // Sengaja kosong: menghapus kolom berarti menghapus data pasien.
    public function down(): void {}

    private function tambah(string $tabel, string $kolom, Closure $definisi): void
    {
        if (! Schema::hasColumn($tabel, $kolom)) {
            Schema::table($tabel, $definisi);
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Batas unik lewat kolom baru, supaya nomor kembar yang mungkin sudah ada di data lama
 * tidak perlu diubah: hanya baris pertama per (tanggal, nomor) yang diberi kunci.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pasien', fn (Blueprint $t) => $t->string('kunci_antrean')->nullable()->unique());

        $terpakai = [];
        DB::table('pasien')->select('id', 'tgl_periksa', 'no_urut')->where('no_urut', '>', 0)
            ->chunkById(500, function ($baris) use (&$terpakai) {
                foreach ($baris as $p) {
                    $kunci = $p->tgl_periksa.'#'.(int) $p->no_urut;
                    if (! isset($terpakai[$kunci])) {
                        $terpakai[$kunci] = true;
                        DB::table('pasien')->where('id', $p->id)->update(['kunci_antrean' => $kunci]);
                    }
                }
            });
    }

    public function down(): void
    {
        Schema::table('pasien', function (Blueprint $t) {
            $t->dropUnique(['kunci_antrean']);
            $t->dropColumn('kunci_antrean');
        });
    }
};

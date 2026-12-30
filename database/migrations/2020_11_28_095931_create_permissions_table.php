<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePermissionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Tabel ini sudah dibuat migrasi spatie (2020_11_24); tanpa penjaga ini migrasi dari nol gagal.
        if (Schema::hasTable('permissions')) {
            return;
        }

        Schema::create('permissions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string("name", 30);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Jangan hapus tabel milik spatie saat rollback.
        if (! Schema::hasColumn('permissions', 'guard_name')) {
            Schema::dropIfExists('permissions');
        }
    }
}

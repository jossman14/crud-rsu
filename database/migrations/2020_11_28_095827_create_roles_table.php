<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateRolesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Tabel ini sudah dibuat migrasi spatie (2020_11_24); tanpa penjaga ini migrasi dari nol gagal.
        if (Schema::hasTable('roles')) {
            return;
        }

        Schema::create('roles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string("name", 20);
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
        if (! Schema::hasColumn('roles', 'guard_name')) {
            Schema::dropIfExists('roles');
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RBAC: peran disimpan di database (bukan ditulis tetap di kode tampilan).
// Role 1 = ADMIN (pengelola), Role 2 = USER (pengguna: pembeli sekaligus penjual). Guest = belum login.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->integer('role_id', true);
            $table->string('kode', 20)->unique();   // ADMIN | USER
            $table->string('nama', 50);
            $table->string('deskripsi', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};

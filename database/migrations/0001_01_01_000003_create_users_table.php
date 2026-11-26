<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tabel users sesuai PDM SIRKULA (user_id, nama, no_whatsapp, password_hash, dst).
// Peran pengguna dirujuk lewat foreign key role_id -> roles.
// Kolom email_verified_at & remember_token ditambahkan untuk alur verifikasi OTP email + "ingat saya".
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->integer('user_id', true);
            $table->string('email', 150)->unique();
            $table->string('nama', 100);
            $table->string('no_whatsapp', 20)->unique();
            $table->string('password_hash', 255);
            $table->integer('role_id');
            $table->string('foto_profil', 255)->nullable();
            $table->string('kota', 100)->nullable();
            $table->enum('status_akun', ['AKTIF', 'SUSPEND', 'NONAKTIF'])->default('AKTIF');
            $table->decimal('rating_rata', 3, 2)->default(0);
            $table->integer('jumlah_ulasan')->default(0);
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->foreign('role_id')->references('role_id')->on('roles');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->integer('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};

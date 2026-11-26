<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Modul "Dompet akun": wallets, ewallet_accounts, withdrawals, notifications
// (wallet_transactions dibuat setelah tabel orders, lihat migration transaksi)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->integer('wallet_id', true);
            $table->integer('user_id')->unique();
            $table->decimal('saldo', 15, 2)->default(0);
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
        });

        Schema::create('ewallet_accounts', function (Blueprint $table) {
            $table->integer('ewallet_id', true);
            $table->integer('user_id');
            $table->enum('provider', ['GOPAY', 'OVO', 'DANA', 'SHOPEEPAY', 'LINKAJA']);
            $table->string('nomor_ewallet', 30);
            $table->string('atas_nama', 100);
            $table->boolean('is_default')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->unique(['user_id', 'provider', 'nomor_ewallet']);
        });

        Schema::create('withdrawals', function (Blueprint $table) {
            $table->integer('withdraw_id', true);
            $table->integer('user_id');
            $table->integer('ewallet_id');
            $table->decimal('jumlah', 15, 2);
            $table->decimal('biaya_admin', 15, 2)->default(0);
            $table->enum('status', ['DIPROSES', 'BERHASIL', 'GAGAL', 'DIBATALKAN'])->default('DIPROSES');
            $table->timestamp('diminta_at')->useCurrent();
            $table->dateTime('diproses_at')->nullable();
            $table->integer('diproses_oleh')->nullable();   // admin yang memproses
            $table->foreign('user_id')->references('user_id')->on('users');
            $table->foreign('ewallet_id')->references('ewallet_id')->on('ewallet_accounts');
            $table->foreign('diproses_oleh')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->bigInteger('notif_id', true);
            $table->integer('user_id');
            $table->string('judul', 100);
            $table->string('isi', 255);
            $table->enum('tipe', ['TRANSAKSI', 'PEMBAYARAN', 'CHAT', 'TIKET', 'PROMO', 'SISTEM'])->default('SISTEM');
            $table->integer('referensi_id')->nullable();
            $table->boolean('is_dibaca')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
            $table->index(['user_id', 'is_dibaca']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('ewallet_accounts');
        Schema::dropIfExists('wallets');
    }
};

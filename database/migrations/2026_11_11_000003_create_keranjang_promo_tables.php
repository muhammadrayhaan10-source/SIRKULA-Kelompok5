<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Modul "Keranjang promo": carts, cart_items, vouchers
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->integer('cart_id', true);
            $table->integer('user_id')->unique();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete();
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->integer('cart_item_id', true);
            $table->integer('cart_id');
            $table->integer('listing_id');
            $table->integer('jumlah')->default(1);
            $table->date('tgl_sewa_mulai')->nullable();
            $table->date('tgl_sewa_selesai')->nullable();
            $table->integer('offer_id')->nullable();
            $table->timestamp('added_at')->useCurrent();

            $table->foreign('cart_id')->references('cart_id')->on('carts')->cascadeOnDelete();
            $table->foreign('listing_id')->references('listing_id')->on('listings')->cascadeOnDelete();
            $table->foreign('offer_id')->references('offer_id')->on('trade_in_offers')->nullOnDelete();
            $table->unique(['cart_id', 'listing_id']);
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->integer('voucher_id', true);
            $table->string('kode', 30)->unique();
            $table->string('deskripsi', 255)->nullable();
            $table->enum('tipe_diskon', ['PERSEN', 'NOMINAL']);
            $table->decimal('nilai_diskon', 15, 2);
            $table->decimal('maks_diskon', 15, 2)->nullable();
            $table->decimal('min_belanja', 15, 2)->default(0);
            $table->enum('berlaku_untuk', ['SEMUA', 'PRELOVED', 'TUKAR_TAMBAH', 'SEWA'])->default('SEMUA');
            $table->integer('kuota')->default(0);
            $table->integer('terpakai')->default(0);
            $table->dateTime('mulai_berlaku');
            $table->dateTime('akhir_berlaku');
            $table->boolean('is_aktif')->default(true);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('cart_items');
        Schema::dropIfExists('carts');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Modul "Komunikasi bantuan": conversations, messages, reviews, support_tickets, ticket_replies
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->integer('conversation_id', true);
            $table->integer('listing_id')->nullable();
            $table->integer('buyer_id');
            $table->integer('seller_id');
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('last_message_at')->nullable();
            $table->foreign('listing_id')->references('listing_id')->on('listings')->nullOnDelete();
            $table->foreign('buyer_id')->references('user_id')->on('users');
            $table->foreign('seller_id')->references('user_id')->on('users');
            $table->unique(['listing_id', 'buyer_id', 'seller_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->bigInteger('message_id', true);
            $table->integer('conversation_id');
            $table->integer('sender_id');
            $table->text('isi_pesan');
            $table->boolean('is_dibaca')->default(false);
            $table->timestamp('sent_at')->useCurrent();
            $table->foreign('conversation_id')->references('conversation_id')->on('conversations')->cascadeOnDelete();
            $table->foreign('sender_id')->references('user_id')->on('users');
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->integer('review_id', true);
            $table->integer('order_id');
            $table->integer('reviewer_id');
            $table->integer('reviewee_id');
            $table->tinyInteger('rating')->unsigned();
            $table->string('komentar', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
            $table->foreign('reviewer_id')->references('user_id')->on('users');
            $table->foreign('reviewee_id')->references('user_id')->on('users');
            $table->unique(['order_id', 'reviewer_id']);
        });

        Schema::create('support_tickets', function (Blueprint $table) {
            $table->integer('ticket_id', true);
            $table->string('nomor_tiket', 30)->unique();
            $table->enum('kategori', ['KENDALA_ESCROW', 'KENDALA_PEMBAYARAN', 'BARANG_TIDAK_SESUAI', 'KETERLAMBATAN_SEWA', 'TUKAR_TAMBAH', 'AKUN', 'LAINNYA'])->default('LAINNYA');
            $table->integer('user_id');
            $table->integer('order_id')->nullable();
            $table->integer('assigned_cs_id')->nullable();
            $table->string('subjek', 150);
            $table->text('deskripsi');
            $table->enum('prioritas', ['RENDAH', 'SEDANG', 'TINGGI'])->default('SEDANG');
            $table->enum('status', ['TERBUKA', 'DIPROSES', 'SELESAI', 'DITUTUP'])->default('TERBUKA');
            $table->timestamp('created_at')->useCurrent();
            $table->dateTime('closed_at')->nullable();
            $table->foreign('user_id')->references('user_id')->on('users');
            $table->foreign('order_id')->references('order_id')->on('orders')->nullOnDelete();
            $table->foreign('assigned_cs_id')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('ticket_replies', function (Blueprint $table) {
            $table->integer('reply_id', true);
            $table->integer('ticket_id');
            $table->integer('user_id');
            $table->text('isi');
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('ticket_id')->references('ticket_id')->on('support_tickets')->cascadeOnDelete();
            $table->foreign('user_id')->references('user_id')->on('users');
        });
    }

    public function down(): void
    {
        foreach (['ticket_replies', 'support_tickets', 'reviews', 'messages', 'conversations'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

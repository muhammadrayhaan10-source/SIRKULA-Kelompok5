<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Modul "Transaksi pembayaran": orders, order_items, voucher_usages, payments, escrow,
// handovers, rental_returns, wallet_transactions
// Alur status order:
//   MENUNGGU_PEMBAYARAN -> DIBAYAR -> MENUNGGU_SERAH_TERIMA -> DIPERIKSA -> SELESAI
//   (sewa: DIPERIKSA -> BERJALAN -> SELESAI setelah barang dikembalikan)
//   DIBATALKAN (ditolak penjual / kedaluwarsa), SENGKETA (barang tidak lolos pengecekan)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->integer('order_id', true);
            $table->string('kode_order', 30)->unique();
            $table->integer('buyer_id');
            $table->integer('seller_id');
            $table->integer('voucher_id')->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('potongan_tukar_tambah', 15, 2)->default(0);
            $table->decimal('total_deposit', 15, 2)->default(0);
            $table->decimal('diskon_voucher', 15, 2)->default(0);
            $table->decimal('biaya_layanan', 15, 2)->default(0);
            $table->decimal('total_bayar', 15, 2)->default(0);
            $table->integer('safezone_id')->nullable();
            $table->dateTime('jadwal_serah_terima')->nullable();
            $table->enum('status', ['MENUNGGU_PEMBAYARAN', 'DIBAYAR', 'MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN', 'SELESAI', 'DIBATALKAN', 'SENGKETA'])
                ->default('MENUNGGU_PEMBAYARAN');
            $table->string('catatan', 255)->nullable();
            // diisi otomatis oleh database karena order dibuat di dalam stored procedure sp_checkout
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('buyer_id')->references('user_id')->on('users');
            $table->foreign('seller_id')->references('user_id')->on('users');
            $table->foreign('voucher_id')->references('voucher_id')->on('vouchers')->nullOnDelete();
            $table->foreign('safezone_id')->references('safezone_id')->on('safezones')->nullOnDelete();
            $table->index(['buyer_id', 'status']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->integer('order_item_id', true);
            $table->integer('order_id');
            $table->integer('listing_id');
            $table->enum('tipe_layanan', ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA']);
            $table->decimal('harga_satuan', 15, 2);
            $table->integer('jumlah')->default(1);
            $table->date('tgl_sewa_mulai')->nullable();
            $table->date('tgl_sewa_selesai')->nullable();
            $table->smallInteger('durasi_hari')->nullable();
            $table->decimal('deposit', 15, 2)->default(0);
            $table->integer('offer_id')->nullable();
            $table->decimal('subtotal', 15, 2);

            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
            $table->foreign('listing_id')->references('listing_id')->on('listings');
            $table->foreign('offer_id')->references('offer_id')->on('trade_in_offers')->nullOnDelete();
        });

        Schema::create('voucher_usages', function (Blueprint $table) {
            $table->integer('usage_id', true);
            $table->integer('voucher_id');
            $table->integer('user_id');
            $table->integer('order_id')->unique();
            $table->timestamp('used_at')->useCurrent();
            $table->foreign('voucher_id')->references('voucher_id')->on('vouchers');
            $table->foreign('user_id')->references('user_id')->on('users');
            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->integer('payment_id', true);
            $table->integer('order_id');
            $table->enum('metode', ['VIRTUAL_ACCOUNT', 'QRIS']);
            $table->enum('bank', ['BCA', 'BNI', 'MANDIRI', 'PERMATA', 'BRI'])->nullable();
            $table->string('nomor_va', 30)->nullable();
            $table->text('qr_payload')->nullable();
            $table->string('referensi_gateway', 100)->nullable();
            $table->decimal('jumlah', 15, 2);
            $table->enum('status', ['PENDING', 'BERHASIL', 'GAGAL', 'KEDALUWARSA', 'REFUND'])->default('PENDING');
            $table->dateTime('kedaluwarsa_at');
            $table->dateTime('dibayar_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
        });

        Schema::create('escrow', function (Blueprint $table) {
            $table->integer('escrow_id', true);
            $table->integer('order_id')->unique();
            $table->integer('payment_id');
            $table->decimal('jumlah_ditahan', 15, 2);
            $table->decimal('deposit_ditahan', 15, 2)->default(0);
            $table->enum('status', ['DITAHAN', 'DILEPAS_KE_PENJUAL', 'DIKEMBALIKAN_KE_PEMBELI', 'SENGKETA'])->default('DITAHAN');
            $table->dateTime('ditahan_at');
            $table->dateTime('dilepas_at')->nullable();
            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
            $table->foreign('payment_id')->references('payment_id')->on('payments');
        });

        Schema::create('handovers', function (Blueprint $table) {
            $table->integer('handover_id', true);
            $table->integer('order_id');
            $table->integer('safezone_id');
            $table->enum('jenis', ['SERAH_TERIMA', 'PENGEMBALIAN'])->default('SERAH_TERIMA');
            $table->dateTime('jadwal');
            $table->dateTime('dikonfirmasi_at')->nullable();
            $table->enum('hasil_cek', ['BELUM_DICEK', 'LOLOS', 'TIDAK_LOLOS'])->default('BELUM_DICEK');
            $table->string('catatan_cek', 255)->nullable();
            $table->string('foto_bukti', 255)->nullable();
            $table->integer('dicek_oleh')->nullable();      // pembeli yang memutuskan lolos / tidak
            $table->boolean('dikonfirmasi_pembeli')->default(false);
            $table->boolean('dikonfirmasi_penjual')->default(false);
            $table->foreign('order_id')->references('order_id')->on('orders')->cascadeOnDelete();
            $table->foreign('safezone_id')->references('safezone_id')->on('safezones');
            $table->foreign('dicek_oleh')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('rental_returns', function (Blueprint $table) {
            $table->integer('return_id', true);
            $table->integer('order_item_id')->unique();
            $table->integer('listing_id');
            $table->integer('dikonfirmasi_oleh')->nullable();   // penjual yang menerima barang kembali
            $table->date('jatuh_tempo');
            $table->dateTime('dikembalikan_at')->nullable();
            $table->smallInteger('hari_terlambat')->default(0);
            $table->decimal('denda', 15, 2)->default(0);
            $table->enum('kondisi_kembali', ['BAIK', 'RUSAK_RINGAN', 'RUSAK_BERAT', 'HILANG'])->nullable();
            $table->decimal('deposit_dikembalikan', 15, 2)->default(0);
            $table->enum('status', ['BERJALAN', 'TERLAMBAT', 'SELESAI', 'BERMASALAH'])->default('BERJALAN');
            $table->string('catatan', 255)->nullable();
            $table->foreign('order_item_id')->references('order_item_id')->on('order_items')->cascadeOnDelete();
            $table->foreign('listing_id')->references('listing_id')->on('listings');
            $table->foreign('dikonfirmasi_oleh')->references('user_id')->on('users')->nullOnDelete();
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->bigInteger('wtrx_id', true);
            $table->integer('wallet_id');
            $table->integer('order_id')->nullable();
            $table->enum('tipe', ['PENDAPATAN', 'PENARIKAN', 'REFUND', 'PENYESUAIAN', 'DENDA', 'BIAYA_LAYANAN']);
            $table->enum('arah', ['MASUK', 'KELUAR']);
            $table->decimal('jumlah', 15, 2);
            $table->decimal('saldo_sesudah', 15, 2)->default(0);
            $table->string('keterangan', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->foreign('wallet_id')->references('wallet_id')->on('wallets');
            $table->foreign('order_id')->references('order_id')->on('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        foreach (['wallet_transactions', 'rental_returns', 'handovers', 'escrow', 'payments', 'voucher_usages', 'order_items', 'orders'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

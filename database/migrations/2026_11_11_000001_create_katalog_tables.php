<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Modul "Katalog barang": categories, safezones, listings, listing_images, trade_in_offers,
// pengajuan_listing (transaksi: pengajuan oleh pengguna, ditinjau admin)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->integer('category_id', true);
            $table->string('nama_kategori', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->integer('parent_id')->nullable();
            $table->foreign('parent_id')->references('category_id')->on('categories')->nullOnDelete();
        });

        Schema::create('safezones', function (Blueprint $table) {
            $table->integer('safezone_id', true);
            $table->string('nama_lokasi', 150);
            $table->enum('jenis', ['FOODCOURT', 'TAMAN', 'MALL', 'KAMPUS', 'LAINNYA']);
            $table->string('alamat', 255);
            $table->string('kota', 100);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->time('jam_buka')->nullable();
            $table->time('jam_tutup')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->integer('listing_id', true);
            $table->integer('seller_id');
            $table->integer('category_id');
            $table->enum('tipe_layanan', ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA']);
            $table->string('judul', 200);
            $table->text('deskripsi')->nullable();
            $table->json('spesifikasi')->nullable();
            $table->enum('kondisi', ['SEPERTI_BARU', 'BAIK', 'CUKUP', 'PERLU_PERBAIKAN'])->default('BAIK');
            $table->string('merek', 100)->nullable();
            $table->decimal('harga', 15, 2)->default(0);
            $table->decimal('harga_sewa_per_hari', 15, 2)->nullable();
            $table->decimal('deposit_sewa', 15, 2)->nullable();
            $table->smallInteger('min_durasi_hari')->nullable();
            $table->smallInteger('max_durasi_hari')->nullable();
            $table->boolean('terima_tukar_tambah')->default(false);
            $table->integer('stok')->default(1);
            $table->integer('safezone_id')->nullable();
            $table->enum('status', ['DRAFT', 'DIAJUKAN', 'AKTIF', 'TERJUAL', 'DISEWA', 'NONAKTIF', 'DITOLAK'])->default('DRAFT');
            $table->integer('jumlah_dilihat')->default(0);
            $table->timestamps();

            $table->foreign('seller_id')->references('user_id')->on('users');
            $table->foreign('category_id')->references('category_id')->on('categories');
            $table->foreign('safezone_id')->references('safezone_id')->on('safezones')->nullOnDelete();
            $table->index(['tipe_layanan', 'status']);
        });

        Schema::create('listing_images', function (Blueprint $table) {
            $table->integer('image_id', true);
            $table->integer('listing_id');
            $table->string('url_gambar', 255);
            $table->boolean('is_utama')->default(false);
            $table->tinyInteger('urutan')->unsigned()->default(0);
            $table->foreign('listing_id')->references('listing_id')->on('listings')->cascadeOnDelete();
        });

        Schema::create('trade_in_offers', function (Blueprint $table) {
            $table->integer('offer_id', true);
            $table->integer('listing_id');
            $table->integer('buyer_id');
            $table->string('nama_barang_tukar', 200);
            $table->text('deskripsi_barang')->nullable();
            $table->enum('kondisi_barang', ['SEPERTI_BARU', 'BAIK', 'CUKUP', 'PERLU_PERBAIKAN'])->default('BAIK');
            $table->string('foto_barang', 255)->nullable();
            $table->decimal('estimasi_nilai', 15, 2);
            $table->decimal('selisih_bayar', 15, 2)->default(0);
            $table->string('catatan_penjual', 255)->nullable();
            $table->enum('status', ['MENUNGGU', 'DITERIMA', 'DITOLAK', 'DIBATALKAN', 'KEDALUWARSA'])->default('MENUNGGU');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('responded_at')->nullable();

            $table->foreign('listing_id')->references('listing_id')->on('listings')->cascadeOnDelete();
            $table->foreign('buyer_id')->references('user_id')->on('users');
        });

        // TRANSAKSI T2: pengajuan listing oleh pengguna (Role 2) lalu ditinjau admin (Role 1)
        Schema::create('pengajuan_listing', function (Blueprint $table) {
            $table->integer('pengajuan_id', true);
            $table->integer('listing_id');
            $table->integer('diajukan_oleh');
            $table->integer('ditinjau_oleh')->nullable();
            $table->enum('status', ['MENUNGGU', 'DISETUJUI', 'DITOLAK'])->default('MENUNGGU');
            $table->string('catatan_admin', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('ditinjau_at')->nullable();

            $table->foreign('listing_id')->references('listing_id')->on('listings')->cascadeOnDelete();
            $table->foreign('diajukan_oleh')->references('user_id')->on('users');
            $table->foreign('ditinjau_oleh')->references('user_id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_listing');
        Schema::dropIfExists('trade_in_offers');
        Schema::dropIfExists('listing_images');
        Schema::dropIfExists('listings');
        Schema::dropIfExists('safezones');
        Schema::dropIfExists('categories');
    }
};

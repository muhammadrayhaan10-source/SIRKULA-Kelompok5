<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Safezone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SiapkanData;
use Tests\TestCase;

/** 3 data master: M1 Kategori, M2 SafeZone, M3 Barang (listing) - CRUD, validasi, pencarian, pagination, relasi, proteksi hapus. */
class MasterDataTest extends TestCase
{
    use RefreshDatabase, SiapkanData;

    public function test_m1_kategori_crud_lengkap_dengan_validasi_pencarian_dan_pagination(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/kategori/create')->assertOk();
        $this->actingAs($admin)->post('/admin/kategori', ['nama_kategori' => ''])->assertSessionHasErrors(['nama_kategori' => 'Nama kategori wajib diisi.']);
        $this->actingAs($admin)->post('/admin/kategori', ['nama_kategori' => 'Buku Bekas'])->assertRedirect('/admin/kategori');
        $this->assertDatabaseHas('categories', ['nama_kategori' => 'Buku Bekas', 'slug' => 'buku-bekas']);
        $this->actingAs($admin)->post('/admin/kategori', ['nama_kategori' => 'Buku Bekas'])->assertSessionHasErrors(['nama_kategori' => 'Nama kategori sudah dipakai, gunakan nama lain.']);

        $id = Category::where('slug', 'buku-bekas')->value('category_id');
        $this->actingAs($admin)->get("/admin/kategori/{$id}/edit")->assertOk()->assertSee('Buku Bekas');
        $this->actingAs($admin)->put("/admin/kategori/{$id}", ['nama_kategori' => 'Buku Kuliah'])->assertRedirect('/admin/kategori');
        $this->assertDatabaseHas('categories', ['category_id' => $id, 'nama_kategori' => 'Buku Kuliah', 'slug' => 'buku-kuliah']);
        $this->actingAs($admin)->put("/admin/kategori/{$id}", ['nama_kategori' => 'Buku Kuliah', 'parent_id' => $id])->assertSessionHasErrors('parent_id');

        // pencarian & pagination (8 per halaman)
        foreach (range(1, 12) as $i) {
            Category::create(['nama_kategori' => "Kategori Uji {$i}", 'slug' => "kategori-uji-{$i}"]);
        }
        $this->actingAs($admin)->get('/admin/kategori')->assertOk()->assertSee('page=2', false);
        $this->actingAs($admin)->get('/admin/kategori?page=2')->assertOk();
        $this->actingAs($admin)->get('/admin/kategori?q=kuliah')->assertOk()->assertSee('Buku Kuliah')->assertDontSee('Kategori Uji 1');

        $this->actingAs($admin)->delete("/admin/kategori/{$id}")->assertRedirect('/admin/kategori');
        $this->assertDatabaseMissing('categories', ['category_id' => $id]);
    }

    public function test_m1_kategori_yang_dipakai_barang_tidak_dapat_dihapus(): void
    {
        $admin = $this->admin();
        $this->buatListing($this->buatUser());
        $kid = $this->kategoriId();

        $this->actingAs($admin)->delete("/admin/kategori/{$kid}")->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['category_id' => $kid]);
        $this->assertStringContainsString('dipakai oleh 1 barang', session('error'));

        $anak = Category::create(['nama_kategori' => 'Induk', 'slug' => 'induk']);
        Category::create(['nama_kategori' => 'Anak', 'slug' => 'anak', 'parent_id' => $anak->category_id]);
        $this->actingAs($admin)->delete("/admin/kategori/{$anak->category_id}")->assertSessionHas('error');
    }

    public function test_m2_safezone_crud_validasi_dan_proteksi_hapus(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/safezone', ['nama_lokasi' => '', 'jenis' => 'XX', 'alamat' => '', 'kota' => ''])->assertSessionHasErrors(['nama_lokasi', 'jenis', 'alamat', 'kota']);
        $this->actingAs($admin)->post('/admin/safezone', ['nama_lokasi' => 'Taman X', 'jenis' => 'TAMAN', 'alamat' => 'Jl X', 'kota' => 'Surabaya', 'jam_buka' => '09:00', 'jam_tutup' => '08:00'])
            ->assertSessionHasErrors('jam_tutup');
        $this->actingAs($admin)->post('/admin/safezone', ['nama_lokasi' => 'Taman X', 'jenis' => 'TAMAN', 'alamat' => 'Jl X', 'kota' => 'Surabaya', 'is_verified' => 1])->assertRedirect('/admin/safezone');
        $id = Safezone::where('nama_lokasi', 'Taman X')->value('safezone_id');
        $this->assertTrue((bool) Safezone::find($id)->is_verified);

        $this->actingAs($admin)->get("/admin/safezone/{$id}/edit")->assertOk();
        $this->actingAs($admin)->put("/admin/safezone/{$id}", ['nama_lokasi' => 'Taman Y', 'jenis' => 'TAMAN', 'alamat' => 'Jl Y', 'kota' => 'Surabaya'])->assertRedirect('/admin/safezone');
        $this->assertDatabaseHas('safezones', ['safezone_id' => $id, 'nama_lokasi' => 'Taman Y', 'is_verified' => false]);
        $this->actingAs($admin)->get('/admin/safezone?q=Taman+Y')->assertOk()->assertSee('Taman Y');

        // dipakai barang -> tidak bisa dihapus
        $this->buatListing($this->buatUser(), 'PRELOVED', ['safezone_id' => $id]);
        $this->actingAs($admin)->delete("/admin/safezone/{$id}")->assertSessionHas('error');
        $this->assertDatabaseHas('safezones', ['safezone_id' => $id]);

        $bebas = Safezone::create(['nama_lokasi' => 'Kosong', 'jenis' => 'MALL', 'alamat' => 'x', 'kota' => 'y']);
        $this->actingAs($admin)->delete("/admin/safezone/{$bebas->safezone_id}")->assertRedirect('/admin/safezone');
        $this->assertDatabaseMissing('safezones', ['safezone_id' => $bebas->safezone_id]);
    }

    public function test_relasi_eloquent_antar_master(): void
    {
        $l = Listing::findOrFail($this->buatListing($this->buatUser()));
        $this->assertSame('Uji', $l->category->nama_kategori);                 // belongsTo
        $this->assertSame('SafeZone Uji', $l->safezone->nama_lokasi);          // belongsTo
        $this->assertSame(1, Category::find($l->category_id)->listings()->count());   // hasMany
        $this->assertSame(1, Safezone::find($l->safezone_id)->listings()->count());   // hasMany
        $this->assertSame($l->seller_id, $l->seller->user_id);
    }

    public function test_m3_barang_crud_pemilik_validasi_dan_proteksi_hapus(): void
    {
        $penjual = $this->buatUser();
        $lain = $this->buatUser();
        $base = ['tipe_layanan' => 'PRELOVED', 'judul' => 'Laptop Uji', 'category_id' => $this->kategoriId(), 'kondisi' => 'BAIK', 'stok' => 1, 'aksi_simpan' => 'DRAFT', 'harga' => 2500000, 'spesifikasi_teks' => "RAM: 8GB\nSSD: 256GB"];

        $this->actingAs($penjual)->get('/listing-saya/create')->assertOk();
        $this->actingAs($penjual)->post('/listing-saya', ['tipe_layanan' => 'SEWA', 'judul' => 'Tenda', 'category_id' => $this->kategoriId(), 'kondisi' => 'BAIK', 'stok' => 1, 'aksi_simpan' => 'DRAFT'])
            ->assertSessionHasErrors(['harga_sewa_per_hari' => 'Tarif sewa per hari wajib diisi untuk barang sewa.', 'deposit_sewa']);
        $this->actingAs($penjual)->post('/listing-saya', ['harga' => 10] + $base)->assertSessionHasErrors('harga');

        $this->actingAs($penjual)->post('/listing-saya', $base)->assertSessionHasNoErrors();
        $l = Listing::where('judul', 'Laptop Uji')->firstOrFail();
        $this->assertSame('DRAFT', $l->status);                                 // belum tayang
        $this->assertSame(['RAM' => '8GB', 'SSD' => '256GB'], $l->spesifikasi);
        $this->actingAs($lain)->get("/listing-saya/{$l->listing_id}/edit")->assertNotFound();

        $this->actingAs($penjual)->put("/listing-saya/{$l->listing_id}", ['judul' => 'Laptop Uji v2', 'harga' => 2400000, 'tipe_layanan' => 'SEWA'] + $base)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('listings', ['listing_id' => $l->listing_id, 'judul' => 'Laptop Uji v2', 'tipe_layanan' => 'PRELOVED']);   // jenis dikunci
        $this->actingAs($lain)->put("/listing-saya/{$l->listing_id}", $base)->assertNotFound();

        // pencarian & pagination pada daftar
        foreach (range(1, 10) as $i) {
            $this->buatListing($penjual, 'PRELOVED', ['judul' => "Barang Massal {$i}"]);
        }
        $this->actingAs($penjual)->get('/listing-saya?tab=PRELOVED')->assertOk()->assertSee('page=2', false);
        $this->actingAs($penjual)->get('/listing-saya?tab=PRELOVED&q=Massal+7')->assertOk()->assertSee('Barang Massal 7')->assertDontSee('Barang Massal 3');

        // listing dengan riwayat transaksi tidak dapat dihapus
        $dipakai = $this->buatListing($penjual, 'PRELOVED', ['judul' => 'Sudah Laku', 'stok' => 5]);
        $this->checkout($this->buatUser(), $dipakai);
        $this->actingAs($penjual)->delete("/listing-saya/{$dipakai}")->assertSessionHas('error');
        $this->assertDatabaseHas('listings', ['listing_id' => $dipakai]);
        $this->actingAs($penjual)->delete("/listing-saya/{$l->listing_id}")->assertSessionHas('success');
        $this->assertDatabaseMissing('listings', ['listing_id' => $l->listing_id]);
    }

    public function test_admin_dapat_membaca_mengubah_status_dan_menghapus_barang(): void
    {
        $admin = $this->admin();
        $penjual = $this->buatUser();
        $lid = $this->buatListing($penjual);
        $this->actingAs($admin)->get('/admin/listing')->assertOk();
        $this->actingAs($admin)->get('/admin/listing?q=Barang&status=AKTIF')->assertOk();
        $this->actingAs($admin)->patch("/admin/listing/{$lid}/status", ['status' => 'NONAKTIF'])->assertSessionHas('success');
        $this->assertDatabaseHas('listings', ['listing_id' => $lid, 'status' => 'NONAKTIF']);

        $this->checkout($this->buatUser(), $this->buatListing($penjual, 'PRELOVED', ['stok' => 1]));
        $terpakai = DB::table('order_items')->value('listing_id');
        $this->actingAs($admin)->delete("/admin/listing/{$terpakai}")->assertSessionHas('error');
        $this->actingAs($admin)->delete("/admin/listing/{$lid}")->assertSessionHas('success');
    }

    public function test_voucher_admin_validasi(): void
    {
        $admin = $this->admin();
        $payload = ['kode' => 'promo1', 'tipe_diskon' => 'PERSEN', 'nilai_diskon' => 150, 'min_belanja' => 0, 'berlaku_untuk' => 'SEMUA', 'kuota' => 1,
            'mulai_berlaku' => now()->format('Y-m-d H:i'), 'akhir_berlaku' => now()->addDay()->format('Y-m-d H:i')];
        $this->actingAs($admin)->post('/admin/voucher', $payload)->assertSessionHas('error');
        $this->actingAs($admin)->post('/admin/voucher', ['nilai_diskon' => 10] + $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('vouchers', ['kode' => 'PROMO1']);
    }
}

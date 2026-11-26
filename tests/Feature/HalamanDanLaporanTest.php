<?php

namespace Tests\Feature;

use App\Services\LaporanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SiapkanData;
use Tests\TestCase;

/** Laporan Query Builder + render seluruh halaman pada berbagai kondisi data. */
class HalamanDanLaporanTest extends TestCase
{
    use RefreshDatabase, SiapkanData;

    private function transaksiSelesai($penjual, $pembeli, array $listing = []): int
    {
        $oid = $this->checkout($pembeli, $this->buatListing($penjual, 'PRELOVED', $listing));
        $this->bayar($pembeli, $oid);
        $this->selesaikanSerahTerima($pembeli, $penjual, $oid);

        return $oid;
    }

    public function test_laporan_query_builder_join_groupby_dan_agregat(): void
    {
        $admin = $this->admin();
        $p1 = $this->buatUser('USER', 'Penjual Satu');
        $p2 = $this->buatUser('USER', 'Penjual Dua');
        $b = $this->buatUser();

        $this->transaksiSelesai($p1, $b, ['harga' => 1000000]);
        $this->transaksiSelesai($p1, $b, ['harga' => 500000]);
        $this->transaksiSelesai($p2, $b, ['harga' => 200000]);
        $sewaOid = $this->checkout($b, $this->buatListing($p2, 'SEWA'), ['tgl_sewa_mulai' => now()->addDay()->toDateString(), 'tgl_sewa_selesai' => now()->addDays(2)->toDateString()]);
        $this->bayar($b, $sewaOid);
        $this->selesaikanSerahTerima($b, $p2, $sewaOid);
        $this->actingAs($p2)->post("/pesanan/{$sewaOid}/kembali", ['kondisi' => 'BAIK']);
        $this->checkout($b, $this->buatListing($p1));      // belum selesai: tidak ikut laporan

        $dari = now()->subDay()->toDateString();
        $sampai = now()->addDay()->toDateString();
        $svc = app(LaporanService::class);

        $layanan = $svc->perLayanan($dari, $sampai)->keyBy('tipe_layanan');
        $this->assertSame(3, (int) $layanan['PRELOVED']->jumlah_order);
        $this->assertEquals(1700000, $layanan['PRELOVED']->total_subtotal);
        $this->assertSame(1, (int) $layanan['SEWA']->jumlah_order);
        $this->assertEquals(20000 + 10000 + 4000, $layanan['PRELOVED']->pendapatan_platform);   // 20.000 + 10.000 + 4.000 (2% min/maks)

        $kat = $svc->perKategori($dari, $sampai);
        $this->assertSame('Uji', $kat->first()->nama_kategori);
        $this->assertSame(4, (int) $kat->first()->jumlah_order);

        $top = $svc->topPenjual($dari, $sampai);
        $this->assertSame('Penjual Satu', $top->first()->nama);
        $this->assertEquals(1500000, $top->first()->pendapatan);

        $this->assertCount(1, $svc->perBulan());
        $this->actingAs($admin)->get("/admin/laporan?dari={$dari}&sampai={$sampai}")->assertOk()->assertSee('Penjual Satu')->assertSee('Per kategori barang');
        $this->actingAs($admin)->get('/admin/laporan?dari=2026-12-31&sampai=2026-01-01')->assertSessionHasErrors('sampai');
        $this->actingAs($admin)->get('/dashboard')->assertOk()->assertSee('Dana di escrow');
    }

    public function test_semua_halaman_pengguna_dirender(): void
    {
        $penjual = $this->buatUser();
        $pembeli = $this->buatUser();
        $pre = $this->buatListing($penjual, 'PRELOVED', ['terima_tukar_tambah' => true, 'spesifikasi' => ['RAM' => '8GB']]);
        $sewa = $this->buatListing($penjual, 'SEWA');
        $tt = $this->buatListing($penjual, 'TUKAR_TAMBAH');
        DB::table('listing_images')->insert(['listing_id' => $pre, 'url_gambar' => 'img/product/large/product-2.webp', 'is_utama' => true, 'urutan' => 0]);

        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $pre, 'jumlah' => 1]);
        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $sewa, 'tgl_sewa_mulai' => now()->addDay()->toDateString(), 'tgl_sewa_selesai' => now()->addDays(3)->toDateString()]);
        $this->actingAs($pembeli)->post("/katalog/{$tt}/tawar", ['nama_barang_tukar' => 'HP Lama', 'kondisi_barang' => 'BAIK', 'estimasi_nilai' => 300000]);
        foreach (['PRELOVED', 'SEWA', 'TUKAR_TAMBAH'] as $tab) {
            $this->actingAs($pembeli)->get("/keranjang?tab={$tab}&voucher=TIDAKADA")->assertOk();
            $this->actingAs($pembeli)->get("/katalog?tipe={$tab}&urut=termurah")->assertOk();
            $this->actingAs($penjual)->get("/listing-saya?tab={$tab}")->assertOk();
        }
        foreach ([$pre, $sewa, $tt] as $id) {
            $this->actingAs($pembeli)->get("/katalog/{$id}")->assertOk();
            $this->actingAs($penjual)->get("/listing-saya/{$id}/edit")->assertOk();
        }
        $this->actingAs($penjual)->get('/listing-saya/create?tipe=SEWA')->assertOk();

        $this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => 'PRELOVED'])->assertSessionHasNoErrors();
        $oid = (int) DB::table('orders')->max('order_id');
        $this->actingAs($pembeli)->get("/pesanan/{$oid}/bayar")->assertOk()->assertSee('Buat Tagihan');
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/bayar", ['metode' => 'QRIS'])->assertSessionHasNoErrors();
        $this->actingAs($pembeli)->get("/pesanan/{$oid}/bayar")->assertOk()->assertSee('SIRKULA-QRIS');
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/bayar", ['metode' => 'VIRTUAL_ACCOUNT', 'bank' => 'BNI']);
        $this->actingAs($pembeli)->get("/pesanan/{$oid}/bayar")->assertOk()->assertSee('Virtual Account BNI');
        $this->actingAs($pembeli)->get("/pesanan/{$oid}")->assertOk();
        $this->actingAs($pembeli)->get('/pesanan?peran=beli&status=MENUNGGU_PEMBAYARAN&tipe=PRELOVED')->assertOk();
        $this->actingAs($pembeli)->post('/pembayaran/' . DB::table('payments')->max('payment_id') . '/simulasi');
        foreach (['/pesanan?peran=jual', "/pesanan/{$oid}", '/listing-saya', '/dashboard'] as $u) {
            $this->actingAs($penjual)->get($u)->assertOk();
        }
        $this->actingAs($penjual)->post("/pesanan/{$oid}/respon", ['terima' => 1, 'safezone_id' => $this->safezoneId(), 'jadwal' => now()->addDay()->format('Y-m-d\TH:i')]);
        $this->actingAs($penjual)->get("/pesanan/{$oid}")->assertOk()->assertSee('SafeZone Uji');
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/serah-terima");
        $this->actingAs($penjual)->post("/pesanan/{$oid}/serah-terima");
        $this->actingAs($pembeli)->get("/pesanan/{$oid}")->assertOk()->assertSee('Barang Lolos Pengecekan');
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/cek", ['hasil' => 'LOLOS']);
        $this->actingAs($pembeli)->get("/pesanan/{$oid}")->assertOk()->assertSee('Kirim Ulasan');

        $this->actingAs($pembeli)->post('/tiket', ['kategori' => 'KENDALA_ESCROW', 'order_id' => $oid, 'subjek' => 'Tanya', 'deskripsi' => 'Halo', 'prioritas' => 'SEDANG'])->assertSessionHasNoErrors();
        $tid = DB::table('support_tickets')->max('ticket_id');
        $this->actingAs($pembeli)->post('/tiket', ['kategori' => 'AKUN', 'order_id' => 99999, 'subjek' => 'X', 'deskripsi' => 'Y', 'prioritas' => 'SEDANG'])->assertSessionHas('error');
        $this->actingAs($pembeli)->post("/chat/mulai/{$pre}")->assertRedirect();
        foreach (['/tiket', "/tiket/{$tid}", '/chat', '/notifikasi', '/profil', "/penjual/{$penjual->user_id}", '/dompet'] as $u) {
            $this->actingAs($pembeli)->get($u)->assertOk();
        }
        $this->actingAs($pembeli)->post('/notifikasi/baca')->assertSessionHas('success');
        $this->actingAs($pembeli)->put('/profil', ['nama' => 'Nama Baru', 'no_whatsapp' => '081211112222', 'kota' => 'Malang'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['user_id' => $pembeli->user_id, 'nama' => 'Nama Baru']);

        $cid = DB::table('conversations')->value('conversation_id');
        $this->actingAs($pembeli)->post("/chat/{$cid}", ['isi_pesan' => 'Masih ada kak?'])->assertRedirect();
        $this->actingAs($penjual)->get("/chat/{$cid}")->assertOk()->assertSee('Masih ada kak?');
        $this->assertDatabaseHas('notifications', ['user_id' => $penjual->user_id, 'tipe' => 'CHAT']);
        $this->actingAs($this->buatUser())->get("/chat/{$cid}")->assertForbidden();
        $this->actingAs($penjual)->post("/chat/mulai/{$pre}")->assertSessionHas('error');
    }

    public function test_halaman_admin_dirender_dengan_data(): void
    {
        $admin = $this->admin();
        $u = $this->buatUser();
        $this->actingAs($u)->post('/tiket', ['kategori' => 'LAINNYA', 'subjek' => 'Bantu', 'deskripsi' => 'Tolong', 'prioritas' => 'TINGGI']);
        $tid = DB::table('support_tickets')->max('ticket_id');
        foreach (['/tiket', '/tiket?status=TERBUKA', "/tiket/{$tid}", '/dashboard', '/admin/user?q=a', '/admin/pesanan?status=SELESAI&q=SRK', '/admin/listing?status=AKTIF', '/admin/penarikan?status=SEMUA', '/admin/pengajuan?status=SEMUA', '/admin/voucher'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}

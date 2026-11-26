<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Services\KedaluwarsaService;
use App\Support\Hitung;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\SiapkanData;
use Tests\TestCase;

class TransaksiTest extends TestCase
{
    use RefreshDatabase, SiapkanData;

    // ---------------------------------------------------------------- T1 Pemesanan (header-detail, DB::transaction)

    public function test_t1_checkout_membuat_header_detail_dan_mengurangi_stok(): void
    {
        $penjual = $this->buatUser();
        $pembeli = $this->buatUser();
        $lid = $this->buatListing($penjual, 'PRELOVED', ['harga' => 1000000, 'stok' => 1]);

        $oid = $this->checkout($pembeli, $lid);
        $o = $this->order($oid);
        $this->assertSame('MENUNGGU_PEMBAYARAN', $o->status);
        $this->assertEquals($pembeli->user_id, $o->buyer_id);        // pelaku tercatat
        $this->assertNotNull($o->created_at);                          // waktu kejadian tercatat
        $this->assertEquals(20000, $o->biaya_layanan);                 // 2% dengan batas maks
        $this->assertEquals(1020000, $o->total_bayar);
        $this->assertDatabaseHas('order_items', ['order_id' => $oid, 'listing_id' => $lid, 'subtotal' => 1000000]);   // detail merujuk master
        $this->assertDatabaseHas('listings', ['listing_id' => $lid, 'stok' => 0, 'status' => 'TERJUAL']);              // perubahan data lain
        $this->assertDatabaseHas('orders', ['order_id' => $oid, 'safezone_id' => $this->safezoneId()]);
    }

    public function test_t1_satu_checkout_banyak_penjual_membuat_banyak_header_dan_gagal_penuh_dengan_rollback(): void
    {
        $p1 = $this->buatUser();
        $p2 = $this->buatUser();
        $pembeli = $this->buatUser();
        $l1 = $this->buatListing($p1, 'PRELOVED', ['harga' => 500000, 'stok' => 3]);
        $l2 = $this->buatListing($p2, 'PRELOVED', ['harga' => 300000, 'stok' => 2]);
        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $l1, 'jumlah' => 2]);
        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $l2, 'jumlah' => 1]);

        // voucher valid kodenya tetapi minimal belanja tidak terpenuhi di semua order -> exception setelah order dibuat -> ROLLBACK
        DB::table('vouchers')->insert(['kode' => 'MAHAL', 'tipe_diskon' => 'NOMINAL', 'nilai_diskon' => 1000, 'min_belanja' => 99999999,
            'berlaku_untuk' => 'SEMUA', 'kuota' => 5, 'mulai_berlaku' => now()->subDay(), 'akhir_berlaku' => now()->addDay()]);
        $this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => 'PRELOVED', 'voucher' => 'MAHAL'])->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseHas('listings', ['listing_id' => $l1, 'stok' => 3]);   // stok tidak berubah
        $this->assertDatabaseHas('listings', ['listing_id' => $l2, 'stok' => 2]);
        $this->assertSame(2, DB::table('cart_items')->count());                        // keranjang utuh

        // tanpa voucher: dua penjual -> dua header, masing-masing satu detail
        $this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => 'PRELOVED'])->assertSessionHasNoErrors();
        $this->assertSame(2, DB::table('orders')->count());
        $this->assertSame(2, DB::table('order_items')->count());
        $this->assertDatabaseHas('listings', ['listing_id' => $l1, 'stok' => 1]);
        $this->assertSame(0, DB::table('cart_items')->count());
    }

    public function test_t1_validasi_bisnis_checkout(): void
    {
        $penjual = $this->buatUser();
        $pembeli = $this->buatUser();
        $lid = $this->buatListing($penjual, 'PRELOVED');

        $this->actingAs($penjual)->post('/keranjang', ['listing_id' => $lid])->assertSessionHas('error');                       // barang sendiri
        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $lid])->assertSessionHasNoErrors();
        $this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => 'PRELOVED', 'voucher' => 'TIDAKADA'])->assertSessionHas('error');
        $this->assertDatabaseCount('orders', 0);
        $this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => 'SEWA'])->assertSessionHas('error');                  // tab kosong
        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $lid, 'jumlah' => 5])->assertSessionHas('error');         // melebihi stok

        $oid = $this->checkout($pembeli, $lid);
        $this->bayar($pembeli, $oid);
        $this->actingAs($penjual)->post("/pesanan/{$oid}/respon", ['terima' => 1, 'safezone_id' => $this->safezoneId(), 'jadwal' => now()->addDay()->format('Y-m-d\TH:i')]);
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/batal")->assertSessionHas('error');         // sudah diterima penjual
        $this->actingAs($this->buatUser())->get("/pesanan/{$oid}")->assertForbidden();               // orang luar

        $l2 = $this->buatListing($penjual);
        $buyer2 = $this->buatUser();
        $oid2 = $this->checkout($buyer2, $l2);
        $this->bayar($buyer2, $oid2);
        $this->actingAs($penjual)->post("/pesanan/{$oid2}/respon", ['terima' => 1, 'safezone_id' => $this->safezoneId(), 'jadwal' => now()->subDay()->format('Y-m-d\TH:i')])
            ->assertSessionHas('error');                                                              // jadwal masa lalu
    }

    public function test_voucher_potongan_batal_dan_refund(): void
    {
        $penjual = $this->buatUser();
        $pembeli = $this->buatUser();
        DB::table('vouchers')->insert(['kode' => 'UJI10', 'tipe_diskon' => 'PERSEN', 'nilai_diskon' => 10, 'maks_diskon' => 50000, 'min_belanja' => 0,
            'berlaku_untuk' => 'SEMUA', 'kuota' => 5, 'mulai_berlaku' => now()->subDay(), 'akhir_berlaku' => now()->addDay()]);
        $lid = $this->buatListing($penjual, 'PRELOVED', ['harga' => 400000, 'stok' => 2]);

        $oid = $this->checkout($pembeli, $lid, [], 'UJI10');
        $this->assertEquals(40000, $this->order($oid)->diskon_voucher);
        $this->assertEquals(1, DB::table('vouchers')->where('kode', 'UJI10')->value('terpakai'));

        $this->actingAs($pembeli)->post("/pesanan/{$oid}/batal")->assertSessionHas('success');
        $this->assertDatabaseHas('listings', ['listing_id' => $lid, 'stok' => 2, 'status' => 'AKTIF']);
        $this->assertEquals(0, DB::table('vouchers')->where('kode', 'UJI10')->value('terpakai'));

        $oid2 = $this->checkout($pembeli, $lid);
        $this->bayar($pembeli, $oid2);
        $total = (float) $this->order($oid2)->total_bayar;
        $this->actingAs($penjual)->post("/pesanan/{$oid2}/respon", ['terima' => 0, 'alasan' => 'Stok habis'])->assertSessionHas('success');
        $this->assertDatabaseHas('orders', ['order_id' => $oid2, 'status' => 'DIBATALKAN']);
        $this->assertDatabaseHas('escrow', ['order_id' => $oid2, 'status' => 'DIKEMBALIKAN_KE_PEMBELI']);
        $this->assertEquals($total, $this->saldo($pembeli));
    }

    // ---------------------------------------------------------------- pembayaran + T3 serah terima & pengecekan

    public function test_t3_serah_terima_pengecekan_lolos_melepas_dana_dan_ulasan(): void
    {
        $penjual = $this->buatUser();
        $pembeli = $this->buatUser();
        $oid = $this->checkout($pembeli, $this->buatListing($penjual, 'PRELOVED', ['harga' => 1000000]));
        $this->bayar($pembeli, $oid);
        $this->assertDatabaseHas('orders', ['order_id' => $oid, 'status' => 'DIBAYAR']);
        $this->assertDatabaseHas('escrow', ['order_id' => $oid, 'status' => 'DITAHAN', 'jumlah_ditahan' => 1020000]);
        $this->assertEquals(0, $this->saldo($penjual));                 // dana belum cair

        $this->selesaikanSerahTerima($pembeli, $penjual, $oid);
        $this->assertDatabaseHas('orders', ['order_id' => $oid, 'status' => 'SELESAI']);
        $this->assertDatabaseHas('escrow', ['order_id' => $oid, 'status' => 'DILEPAS_KE_PENJUAL']);
        $this->assertDatabaseHas('handovers', ['order_id' => $oid, 'hasil_cek' => 'LOLOS', 'dicek_oleh' => $pembeli->user_id, 'safezone_id' => $this->safezoneId()]);
        $this->assertEquals(1000000, $this->saldo($penjual));            // perubahan data lain: saldo penjual
        $this->assertDatabaseHas('wallet_transactions', ['order_id' => $oid, 'tipe' => 'PENDAPATAN', 'saldo_sesudah' => 1000000]);

        $this->actingAs($pembeli)->post("/pesanan/{$oid}/ulasan", ['rating' => 5, 'komentar' => 'Mantap'])->assertSessionHas('success');
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/ulasan", ['rating' => 1])->assertSessionHas('error');
        $this->assertEquals(5.0, (float) User::find($penjual->user_id)->rating_rata);
        $this->actingAs($pembeli)->get("/pesanan/{$oid}")->assertOk();
    }

    public function test_t3_tidak_lolos_menjadi_sengketa_dengan_tiket_otomatis_ditangani_admin(): void
    {
        $penjual = $this->buatUser();
        $pembeli = $this->buatUser();
        $admin = $this->admin();
        $oid = $this->checkout($pembeli, $this->buatListing($penjual));
        $this->bayar($pembeli, $oid);
        $this->actingAs($penjual)->post("/pesanan/{$oid}/respon", ['terima' => 1, 'safezone_id' => $this->safezoneId(), 'jadwal' => now()->addDay()->format('Y-m-d\TH:i')]);
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/serah-terima");
        $this->actingAs($penjual)->post("/pesanan/{$oid}/serah-terima");

        $this->actingAs($pembeli)->post("/pesanan/{$oid}/cek", ['hasil' => 'TIDAK_LOLOS'])->assertSessionHasErrors('catatan');
        $this->actingAs($pembeli)->post("/pesanan/{$oid}/cek", ['hasil' => 'TIDAK_LOLOS', 'catatan' => 'Layar retak'])->assertSessionHas('success');
        $this->assertDatabaseHas('orders', ['order_id' => $oid, 'status' => 'SENGKETA']);
        $this->assertDatabaseHas('escrow', ['order_id' => $oid, 'status' => 'SENGKETA']);
        $this->assertEquals(0, $this->saldo($penjual));

        $t = DB::table('support_tickets')->where('order_id', $oid)->first();
        $this->assertMatchesRegularExpression('/^SRK-\d{5}$/', $t->nomor_tiket);
        $this->actingAs($admin)->get("/tiket/{$t->ticket_id}")->assertOk()->assertSee('Layar retak');
        $this->actingAs($this->buatUser())->get("/tiket/{$t->ticket_id}")->assertForbidden();
        $this->actingAs($admin)->post("/tiket/{$t->ticket_id}/balas", ['isi' => 'Kami bantu proses.'])->assertSessionHas('success');
        $this->assertDatabaseHas('support_tickets', ['ticket_id' => $t->ticket_id, 'status' => 'DIPROSES', 'assigned_cs_id' => $admin->user_id]);
        $this->assertDatabaseHas('notifications', ['user_id' => $pembeli->user_id, 'tipe' => 'TIKET']);
        $this->actingAs($admin)->patch("/tiket/{$t->ticket_id}/status", ['status' => 'SELESAI'])->assertSessionHas('success');
        $this->actingAs($pembeli)->post("/tiket/{$t->ticket_id}/balas", ['isi' => 'Terima kasih'])->assertSessionHas('error');
    }

    // ---------------------------------------------------------------- T5 Pengembalian sewa

    public function test_t5_sewa_deposit_denda_keterlambatan_dan_bentrok_jadwal(): void
    {
        $penjual = $this->buatUser();
        $penyewa = $this->buatUser();
        $lain = $this->buatUser();
        $lid = $this->buatListing($penjual, 'SEWA', ['harga_sewa_per_hari' => 50000, 'deposit_sewa' => 200000, 'stok' => 1]);
        $mulai = now()->addDay()->toDateString();
        $selesai = now()->addDays(5)->toDateString();

        $oid = $this->checkout($penyewa, $lid, ['tgl_sewa_mulai' => $mulai, 'tgl_sewa_selesai' => $selesai]);
        $o = $this->order($oid);
        $this->assertEquals(250000, $o->subtotal);
        $this->assertEquals(200000, $o->total_deposit);
        $this->assertEquals(5000, $o->biaya_layanan);
        $this->assertEquals(455000, $o->total_bayar);

        $this->actingAs($lain)->post('/keranjang', ['listing_id' => $lid, 'tgl_sewa_mulai' => $mulai, 'tgl_sewa_selesai' => $selesai]);
        $this->actingAs($lain)->post('/keranjang/checkout', ['tipe' => 'SEWA'])->assertSessionHas('error');   // bentrok

        $this->bayar($penyewa, $oid);
        $this->selesaikanSerahTerima($penyewa, $penjual, $oid);
        $this->assertDatabaseHas('orders', ['order_id' => $oid, 'status' => 'BERJALAN']);
        $this->assertDatabaseHas('listings', ['listing_id' => $lid, 'status' => 'DISEWA']);
        $this->assertEquals(250000, $this->saldo($penjual));
        $this->assertDatabaseHas('rental_returns', ['status' => 'BERJALAN', 'listing_id' => $lid]);

        DB::table('order_items')->where('order_id', $oid)->update(['tgl_sewa_selesai' => now()->subDays(2)->toDateString()]);
        DB::table('rental_returns')->update(['jatuh_tempo' => now()->subDays(2)->toDateString()]);
        $hasil = app(KedaluwarsaService::class)->jalankan();
        $this->assertSame(1, $hasil['terlambat']);
        $this->assertDatabaseHas('rental_returns', ['status' => 'TERLAMBAT', 'hari_terlambat' => 2]);

        $this->actingAs($penjual)->post("/pesanan/{$oid}/kembali", ['kondisi' => 'BAIK'])->assertSessionHas('success');
        $this->assertDatabaseHas('rental_returns', ['denda' => 100000, 'deposit_dikembalikan' => 100000, 'status' => 'BERMASALAH', 'dikonfirmasi_oleh' => $penjual->user_id]);
        $this->assertEquals(100000, $this->saldo($penyewa));
        $this->assertEquals(350000, $this->saldo($penjual));
        $this->assertDatabaseHas('orders', ['order_id' => $oid, 'status' => 'SELESAI']);
        $this->assertDatabaseHas('listings', ['listing_id' => $lid, 'status' => 'AKTIF']);
    }

    public function test_t5_kondisi_rusak_ringan_memotong_25_persen_deposit(): void
    {
        $penjual = $this->buatUser();
        $penyewa = $this->buatUser();
        $oid = $this->checkout($penyewa, $this->buatListing($penjual, 'SEWA'), ['tgl_sewa_mulai' => now()->addDay()->toDateString(), 'tgl_sewa_selesai' => now()->addDays(2)->toDateString()]);
        $this->bayar($penyewa, $oid);
        $this->selesaikanSerahTerima($penyewa, $penjual, $oid);
        $this->actingAs($penjual)->post("/pesanan/{$oid}/kembali", ['kondisi' => 'RUSAK_RINGAN'])->assertSessionHas('success');
        $this->assertEquals(150000, $this->saldo($penyewa));          // 200.000 - 25%
        $this->actingAs($penyewa)->post("/pesanan/{$oid}/kembali", ['kondisi' => 'BAIK'])->assertSessionHas('error');   // hanya penjual
    }

    // ---------------------------------------------------------------- tukar tambah

    public function test_tukar_tambah_penawaran_diterima_lalu_checkout_dengan_potongan(): void
    {
        $penjual = $this->buatUser();
        $pembeli = $this->buatUser();
        $lid = $this->buatListing($penjual, 'TUKAR_TAMBAH', ['harga' => 9850000]);

        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $lid])->assertSessionHasNoErrors();
        $this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => 'TUKAR_TAMBAH'])->assertSessionHas('error');
        DB::table('cart_items')->delete();

        $this->actingAs($pembeli)->post("/katalog/{$lid}/tawar", ['nama_barang_tukar' => 'iPhone 12 128GB', 'kondisi_barang' => 'BAIK', 'estimasi_nilai' => 6450000])->assertSessionHas('success');
        $offer = DB::table('trade_in_offers')->first();
        $this->assertEquals(3400000, $offer->selisih_bayar);
        $this->assertDatabaseHas('notifications', ['user_id' => $penjual->user_id, 'judul' => 'Penawaran tukar tambah baru']);
        $this->actingAs($pembeli)->post("/katalog/{$lid}/tawar", ['nama_barang_tukar' => 'X', 'kondisi_barang' => 'BAIK', 'estimasi_nilai' => 1000])->assertSessionHas('error');
        $this->actingAs($pembeli)->post("/tawaran/{$offer->offer_id}/tanggapi", ['terima' => 1])->assertSessionHas('error');
        $this->actingAs($penjual)->post("/tawaran/{$offer->offer_id}/tanggapi", ['terima' => 1])->assertSessionHas('success');

        $oid = $this->checkout($pembeli, $lid, ['offer_id' => $offer->offer_id]);
        $o = $this->order($oid);
        $this->assertEquals(9850000, $o->subtotal);
        $this->assertEquals(6450000, $o->potongan_tukar_tambah);
        $this->assertEquals(3400000 + $o->biaya_layanan, (float) $o->total_bayar);
        $this->bayar($pembeli, $oid);
        $this->selesaikanSerahTerima($pembeli, $penjual, $oid);
        $this->assertEquals(3400000, $this->saldo($penjual));
    }

    // ---------------------------------------------------------------- dompet & penarikan (user -> admin)

    public function test_penarikan_diajukan_user_dan_diproses_admin(): void
    {
        $u = $this->buatUser();
        $admin = $this->admin();
        $this->actingAs($u)->post('/dompet/rekening', ['provider' => 'GOPAY', 'nomor_ewallet' => '081234567890', 'atas_nama' => 'Uji'])->assertSessionHasNoErrors();
        $ew = DB::table('ewallet_accounts')->where('user_id', $u->user_id)->value('ewallet_id');

        $this->actingAs($u)->post('/dompet/tarik', ['ewallet_id' => $ew, 'jumlah' => 50000])->assertSessionHas('error');   // saldo kurang
        $this->assertDatabaseCount('withdrawals', 0);

        $this->isiSaldo($u, 100000);
        $this->actingAs($u)->post('/dompet/tarik', ['ewallet_id' => $ew, 'jumlah' => 50000])->assertSessionHas('success');
        $this->assertEquals(47500, $this->saldo($u));                          // 100.000 - 50.000 - biaya admin 2.500
        $wid = DB::table('withdrawals')->value('withdraw_id');

        $this->actingAs($u)->post("/admin/penarikan/{$wid}", ['aksi' => 'BERHASIL'])->assertForbidden();   // user tidak boleh memproses
        $this->actingAs($admin)->post("/admin/penarikan/{$wid}", ['aksi' => 'GAGAL'])->assertSessionHas('success');
        $this->assertEquals(100000, $this->saldo($u));
        $this->assertDatabaseHas('withdrawals', ['withdraw_id' => $wid, 'status' => 'GAGAL', 'diproses_oleh' => $admin->user_id]);
        $this->actingAs($admin)->post("/admin/penarikan/{$wid}", ['aksi' => 'BERHASIL'])->assertSessionHas('error');
        $this->actingAs($u)->post('/dompet/tarik', ['ewallet_id' => $ew, 'jumlah' => 5000])->assertSessionHasErrors('jumlah');
    }

    // ---------------------------------------------------------------- rumus

    public function test_rumus_bisnis(): void
    {
        $this->assertSame(5, Hitung::durasi('2026-04-04', '2026-04-08'));
        $this->assertEquals(2000, Hitung::biayaLayanan(50000));
        $this->assertEquals(20000, Hitung::biayaLayanan(5000000));
        $this->assertEquals(0, Hitung::biayaLayanan(0));
        $this->assertEquals(0, Hitung::selisihTukarTambah(100, 500));
        $this->assertEquals(3400000, Hitung::selisihTukarTambah(9850000, 6450000));
        $this->assertEquals(2500, Hitung::biayaTarik());
    }
}

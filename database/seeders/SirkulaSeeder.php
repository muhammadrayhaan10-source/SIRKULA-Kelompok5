<?php

namespace Database\Seeders;

use App\Models\CartItem;
use App\Models\Category;
use App\Models\EwalletAccount;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Role;
use App\Models\Safezone;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\Voucher;
use App\Services\CheckoutService;
use App\Services\DompetService;
use App\Services\PengajuanListingService;
use App\Services\PesananService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data awal untuk demo: pengguna (kata sandi: password123), data master, dan riwayat transaksi
 * yang dibuat lewat service yang sama dengan aplikasi (bukan insert langsung).
 */
class SirkulaSeeder extends Seeder
{
    public function run(): void
    {
        $roleAdmin = Role::where('kode', 'ADMIN')->value('role_id');
        $roleUser = Role::where('kode', 'USER')->value('role_id');

        // ---------- pengguna (dompet & keranjang dibuat otomatis oleh event User::created) ----------
        $buat = function (string $email, string $nama, string $wa, int $role) {
            $u = new User(['email' => $email, 'nama' => $nama, 'no_whatsapp' => $wa, 'password_hash' => 'password123', 'role_id' => $role, 'kota' => 'Surabaya']);
            $u->forceFill(['email_verified_at' => now()])->save();

            return $u;
        };
        $admin = $buat('admin@sirkula.test', 'Admin SIRKULA', '081200000001', $roleAdmin);
        $buat('admin2@sirkula.test', 'Sari (Sirkula Care)', '081200000002', $roleAdmin);
        $ray = $buat('rayhaan@sirkula.test', 'Muhammad Rayhaan', '081234567890', $roleUser);
        $dimas = $buat('dimas@sirkula.test', 'Dimas Aditya', '081234567891', $roleUser);
        $annisa = $buat('annisa@sirkula.test', 'Annisa Rahmawati', '081234567892', $roleUser);
        $gilang = $buat('gilang@sirkula.test', 'Gilang Firmansyah', '081234567893', $roleUser);
        $sarah = $buat('sarah@sirkula.test', 'Sarah Nabila', '081234567894', $roleUser);

        // ---------- data master M1: kategori ----------
        $kat = [];
        foreach (['Gadget & Laptop', 'Kamera & Fotografi', 'Alat Outdoor', 'Elektronik & Alat Lab', 'Buku & Kuliah', 'Fashion', 'Perabot Kos', 'Olahraga', 'Hobi & Mainan', 'Alat Musik'] as $n) {
            $kat[$n] = Category::create(['nama_kategori' => $n, 'slug' => Str::slug($n)])->category_id;
        }

        // ---------- data master M2: SafeZone ----------
        $zone = [];
        foreach ([
            ['Kantin FEB Kampus C Unair', 'KAMPUS', 'Jl. Dharmawangsa Dalam, Kampus C Unair', -7.2680, 112.7849],
            ['Perpustakaan Pusat Kampus C', 'KAMPUS', 'Kampus C Unair, Mulyorejo', -7.2672, 112.7861],
            ['Taman Bungkul', 'TAMAN', 'Jl. Raya Darmo, Surabaya', -7.2910, 112.7396],
            ['Galaxy Mall Surabaya', 'MALL', 'Jl. Dharmahusada Indah Timur', -7.2757, 112.7800],
            ['Foodcourt Pakuwon Mall', 'FOODCOURT', 'Jl. Puncak Indah Lontar', -7.2894, 112.6764],
            ['Taman Flora', 'TAMAN', 'Jl. Bratang Binangun, Surabaya', -7.2992, 112.7596],
            ['Foodcourt Tunjungan Plaza', 'FOODCOURT', 'Jl. Basuki Rahmat, Surabaya', -7.2625, 112.7406],
            ['Kantin Fakultas Vokasi Unair', 'KAMPUS', 'Kampus B Unair, Airlangga', -7.2656, 112.7585],
            ['Ciputra World Surabaya', 'MALL', 'Jl. Mayjend Sungkono, Surabaya', -7.2915, 112.7183],
        ] as [$nama, $jenis, $alamat, $lat, $lng]) {
            $zone[$nama] = Safezone::create(['nama_lokasi' => $nama, 'jenis' => $jenis, 'alamat' => $alamat, 'kota' => 'Surabaya',
                'latitude' => $lat, 'longitude' => $lng, 'jam_buka' => '08:00', 'jam_tutup' => '21:00', 'is_verified' => true])->safezone_id;
        }
        $zFeb = $zone['Kantin FEB Kampus C Unair'];
        $zPerpus = $zone['Perpustakaan Pusat Kampus C'];
        $zGalaxy = $zone['Galaxy Mall Surabaya'];

        // ---------- voucher ----------
        foreach ([
            ['SIRKULA10', 'Diskon 10% semua layanan (maks Rp25.000)', 'PERSEN', 10, 25000, 50000, 'SEMUA', 100],
            ['TRADEIN-BERKAH50K', 'Potongan Rp50.000 untuk tukar tambah', 'NOMINAL', 50000, null, 1000000, 'TUKAR_TAMBAH', 50],
            ['SEWAHEMAT', 'Diskon 15% sewa barang (maks Rp30.000)', 'PERSEN', 15, 30000, 50000, 'SEWA', 50],
        ] as [$kode, $desk, $tipe, $nilai, $maks, $min, $untuk, $kuota]) {
            Voucher::create(['kode' => $kode, 'deskripsi' => $desk, 'tipe_diskon' => $tipe, 'nilai_diskon' => $nilai, 'maks_diskon' => $maks,
                'min_belanja' => $min, 'berlaku_untuk' => $untuk, 'kuota' => $kuota, 'mulai_berlaku' => now()->subDays(7),
                'akhir_berlaku' => now()->addMonths(3), 'is_aktif' => true]);
        }

        EwalletAccount::create(['user_id' => $ray->user_id, 'provider' => 'GOPAY', 'nomor_ewallet' => '081234567890', 'atas_nama' => 'Muhammad Rayhaan', 'is_default' => true]);
        EwalletAccount::create(['user_id' => $dimas->user_id, 'provider' => 'DANA', 'nomor_ewallet' => '081234567891', 'atas_nama' => 'Dimas Aditya', 'is_default' => true]);

        // ---------- data master M3: barang (listing) ----------
        $listing = function (User $penjual, array $d, int $gambar) {
            $l = Listing::create($d + ['seller_id' => $penjual->user_id, 'status' => 'AKTIF', 'harga' => 0]);
            ListingImage::create(['listing_id' => $l->listing_id, 'url_gambar' => "img/product/large/product-$gambar.webp", 'is_utama' => true, 'urutan' => 0]);

            return $l;
        };

        $ipad = $listing($ray, ['category_id' => $kat['Gadget & Laptop'], 'tipe_layanan' => 'PRELOVED', 'judul' => 'iPad 9th Gen 64GB Silver WiFi - Mulus Lengkap Box & Charger',
            'deskripsi' => 'Dipakai kuliah, layar bebas goresan, battery health 89%. Lengkap box dan kabel.', 'spesifikasi' => ['Layar & Sentuh' => '100%', 'Battery Health' => '89%', 'Kelengkapan' => 'Fullset OH'],
            'kondisi' => 'SEPERTI_BARU', 'merek' => 'Apple', 'harga' => 3850000, 'stok' => 1, 'safezone_id' => $zFeb], 1);
        $keyboard = $listing($ray, ['category_id' => $kat['Gadget & Laptop'], 'tipe_layanan' => 'PRELOVED', 'judul' => 'Keychron K2 V2 Wireless RGB Hot-swap',
            'deskripsi' => 'Kondisi 95% mulus, switch brown.', 'kondisi' => 'BAIK', 'merek' => 'Keychron', 'harga' => 850000, 'stok' => 1, 'safezone_id' => $zPerpus], 2);
        $buku = $listing($sarah, ['category_id' => $kat['Buku & Kuliah'], 'tipe_layanan' => 'PRELOVED', 'judul' => 'Buku Kalkulus Edisi 9 Purcell',
            'deskripsi' => 'Rapi, tanpa coretan.', 'kondisi' => 'BAIK', 'harga' => 85000, 'stok' => 3, 'safezone_id' => $zPerpus], 3);
        $listing($sarah, ['category_id' => $kat['Fashion'], 'tipe_layanan' => 'PRELOVED', 'judul' => 'Jaket Parka Outdoor Waterproof', 'deskripsi' => 'Ukuran L, jarang dipakai.',
            'kondisi' => 'BAIK', 'merek' => 'Eiger', 'harga' => 295000, 'stok' => 1, 'safezone_id' => $zFeb], 4);
        $listing($annisa, ['category_id' => $kat['Perabot Kos'], 'tipe_layanan' => 'PRELOVED', 'judul' => 'Kipas Angin Berdiri Miyako 16"', 'deskripsi' => 'Berfungsi normal, 3 kecepatan.',
            'kondisi' => 'CUKUP', 'harga' => 150000, 'stok' => 2, 'safezone_id' => $zFeb], 5);
        $iphone = $listing($dimas, ['category_id' => $kat['Gadget & Laptop'], 'tipe_layanan' => 'TUKAR_TAMBAH', 'judul' => 'iPhone 13 Pro 128GB Sierra Blue',
            'deskripsi' => 'Mulus 98%, battery health 89%, bisa tukar tambah.', 'kondisi' => 'SEPERTI_BARU', 'merek' => 'Apple', 'harga' => 9850000, 'terima_tukar_tambah' => true, 'stok' => 1, 'safezone_id' => $zGalaxy], 4);
        $listing($dimas, ['category_id' => $kat['Elektronik & Alat Lab'], 'tipe_layanan' => 'TUKAR_TAMBAH', 'judul' => 'Sony WH-1000XM4 Wireless Noise Cancelling',
            'deskripsi' => 'Like new, garansi toko 30 hari.', 'kondisi' => 'SEPERTI_BARU', 'merek' => 'Sony', 'harga' => 2750000, 'terima_tukar_tambah' => true, 'stok' => 1, 'safezone_id' => $zGalaxy], 5);
        $tenda = $listing($gilang, ['category_id' => $kat['Alat Outdoor'], 'tipe_layanan' => 'SEWA', 'judul' => 'Tenda Dome Eiger 4P + Frame Aluminium',
            'deskripsi' => 'Bersih, pasak dan matras lengkap.', 'kondisi' => 'BAIK', 'merek' => 'Eiger', 'harga_sewa_per_hari' => 50000, 'deposit_sewa' => 200000,
            'min_durasi_hari' => 1, 'max_durasi_hari' => 14, 'stok' => 2, 'safezone_id' => $zFeb], 6);
        $listing($annisa, ['category_id' => $kat['Kamera & Fotografi'], 'tipe_layanan' => 'SEWA', 'judul' => 'Sony Alpha A6400 + Lensa Kit', 'deskripsi' => 'Cocok untuk vlog dan dokumentasi acara.',
            'kondisi' => 'SEPERTI_BARU', 'merek' => 'Sony', 'harga_sewa_per_hari' => 100000, 'deposit_sewa' => 1000000, 'min_durasi_hari' => 1, 'max_durasi_hari' => 7, 'stok' => 1, 'safezone_id' => $zPerpus], 2);
        $listing($gilang, ['category_id' => $kat['Alat Outdoor'], 'tipe_layanan' => 'SEWA', 'judul' => 'Carrier Eiger 60L + Rain Cover', 'deskripsi' => 'Nyaman untuk pendakian 2-3 hari.',
            'kondisi' => 'BAIK', 'merek' => 'Eiger', 'harga_sewa_per_hari' => 35000, 'deposit_sewa' => 150000, 'min_durasi_hari' => 1, 'max_durasi_hari' => 10, 'stok' => 2, 'safezone_id' => $zFeb], 6);

        // ---------- T2: pengajuan listing (pengguna mengajukan, admin meninjau) ----------
        $pengajuan = app(PengajuanListingService::class);
        $menunggu = $listing($annisa, ['category_id' => $kat['Hobi & Mainan'], 'tipe_layanan' => 'PRELOVED', 'judul' => 'Nintendo Switch OLED Bonus 2 Game', 'deskripsi' => 'Lengkap box, garansi habis.',
            'kondisi' => 'BAIK', 'harga' => 4200000, 'stok' => 1, 'safezone_id' => $zGalaxy], 3);
        $menunggu->update(['status' => 'DRAFT']);
        $pengajuan->ajukan($annisa, $menunggu->listing_id);                     // menunggu ditinjau admin
        $ditolak = $listing($gilang, ['category_id' => $kat['Fashion'], 'tipe_layanan' => 'PRELOVED', 'judul' => 'Sepatu Replika Branded', 'deskripsi' => 'Barang replika.',
            'kondisi' => 'BAIK', 'harga' => 300000, 'stok' => 1], 4);
        $ditolak->update(['status' => 'DRAFT']);
        $p = $pengajuan->ajukan($gilang, $ditolak->listing_id);
        $pengajuan->tinjau($admin, $p->pengajuan_id, false, 'Barang replika tidak diperbolehkan di SIRKULA.');

        // ---------- transaksi demo lewat service ----------
        $checkout = function (User $user, string $tipe, Listing $l, array $extra = [], ?string $voucher = null) {
            CartItem::create(['cart_id' => $user->cart->cart_id, 'listing_id' => $l->listing_id, 'jumlah' => 1] + $extra);

            return app(CheckoutService::class)->checkout($user, $tipe, $voucher)->first();
        };
        $svc = app(PesananService::class);
        $bayar = function (User $pembeli, $order) use ($svc) {
            $pay = $svc->buatPembayaran($pembeli, $order->order_id, 'VIRTUAL_ACCOUNT', 'BCA');
            $svc->konfirmasiPembayaran($pay->payment_id);
        };
        $selesai = function ($order, User $penjual, User $pembeli, int $zona) use ($svc) {
            $svc->respon($penjual, $order->order_id, true, $zona, now()->addDay()->toDateTimeString(), null);
            $svc->konfirmasiSerahTerima($pembeli, $order->order_id);
            $svc->konfirmasiSerahTerima($penjual, $order->order_id);
            $svc->hasilPengecekan($pembeli, $order->order_id, 'LOLOS', 'Barang sesuai deskripsi');
        };

        // Preloved selesai dengan voucher + saling ulasan
        $o1 = $checkout($annisa, 'PRELOVED', $buku, [], 'SIRKULA10');
        $bayar($annisa, $o1);
        $selesai($o1, $sarah, $annisa, $zPerpus);
        $svc->beriUlasan($annisa, $o1->order_id, 5, 'Bukunya masih rapi tidak ada coretan mengganggu. Fast response banget chatnya!');
        $svc->beriUlasan($sarah, $o1->order_id, 5, 'Pembeli ramah dan tepat waktu.');

        // Sewa selesai: Dimas menyewa tenda milik Gilang
        $o2 = $checkout($dimas, 'SEWA', $tenda, ['tgl_sewa_mulai' => now()->addDay()->toDateString(), 'tgl_sewa_selesai' => now()->addDays(3)->toDateString()]);
        $bayar($dimas, $o2);
        $selesai($o2, $gilang, $dimas, $zFeb);
        $svc->kembalikanSewa($gilang, $o2->order_id, 'BAIK', 'Tenda kembali bersih');
        $svc->beriUlasan($dimas, $o2->order_id, 5, 'Tenda bersih, pasak dan matras lengkap. Sewa 3 hari untuk camping sangat terbantu.');

        // Pesanan sudah dibayar, menunggu tanggapan penjual: Gilang membeli Keychron dari Rayhaan
        $o3 = $checkout($gilang, 'PRELOVED', $keyboard);
        $bayar($gilang, $o3);

        // Pesanan belum dibayar: Sarah membeli iPad
        $checkout($sarah, 'PRELOVED', $ipad);

        // Penarikan dana: Gilang (saldo dari sewa) mengajukan, menunggu admin
        EwalletAccount::create(['user_id' => $gilang->user_id, 'provider' => 'OVO', 'nomor_ewallet' => '081234567893', 'atas_nama' => 'Gilang Firmansyah', 'is_default' => true]);
        app(DompetService::class)->ajukanPenarikan($gilang, EwalletAccount::where('user_id', $gilang->user_id)->value('ewallet_id'), 100000);

        // Tiket bantuan contoh dengan balasan admin
        $t = SupportTicket::create(['nomor_tiket' => '', 'kategori' => 'KETERLAMBATAN_SEWA', 'user_id' => $ray->user_id, 'subjek' => 'Peminjam belum mengembalikan barang',
            'deskripsi' => 'Peminjam belum mengembalikan tenda pada jadwal yang disepakati di SafeZone.', 'prioritas' => 'SEDANG']);
        TicketReply::create(['ticket_id' => $t->ticket_id, 'user_id' => $admin->user_id, 'isi' => 'Terima kasih laporannya. Kami hubungi peminjam hari ini.']);
    }
}

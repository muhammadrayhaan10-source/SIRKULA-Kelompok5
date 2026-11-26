<?php

namespace Tests\Concerns;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Role;
use App\Models\Safezone;
use App\Models\User;
use App\Models\Wallet;
use App\Services\DompetService;
use Illuminate\Support\Facades\DB;

/** Pembuat data uji: pengguna per role, data master, listing, dan helper alur transaksi lewat HTTP. */
trait SiapkanData
{
    protected int $seq = 0;

    protected function role(string $kode): int
    {
        return Role::firstOrCreate(['kode' => $kode], ['nama' => $kode === 'ADMIN' ? 'Admin (Pengelola)' : 'Pengguna'])->role_id;
    }

    protected function buatUser(string $kode = 'USER', ?string $nama = null): User
    {
        $n = ++$this->seq . substr(uniqid(), -6);
        $u = new User([
            'email' => "u{$n}@sirkula.test", 'nama' => $nama ?? "Pengguna {$n}", 'no_whatsapp' => '08' . str_pad(substr(preg_replace('/\D/', '', $n), 0, 10), 10, '1'),
            'password_hash' => 'password123', 'role_id' => $this->role($kode), 'kota' => 'Surabaya',
        ]);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u;
    }

    protected function admin(): User { return $this->buatUser('ADMIN', 'Admin Uji'); }

    protected function kategoriId(): int
    {
        return Category::firstOrCreate(['slug' => 'uji'], ['nama_kategori' => 'Uji'])->category_id;
    }

    protected function safezoneId(): int
    {
        return Safezone::firstOrCreate(['nama_lokasi' => 'SafeZone Uji'], ['jenis' => 'KAMPUS', 'alamat' => 'Jl. Uji', 'kota' => 'Surabaya', 'is_verified' => true])->safezone_id;
    }

    protected function buatListing(User $penjual, string $tipe = 'PRELOVED', array $o = []): int
    {
        return Listing::create($o + [
            'seller_id' => $penjual->user_id, 'category_id' => $this->kategoriId(), 'tipe_layanan' => $tipe, 'judul' => "Barang {$tipe} " . uniqid(),
            'kondisi' => 'BAIK', 'harga' => $tipe === 'SEWA' ? 0 : 1000000, 'harga_sewa_per_hari' => $tipe === 'SEWA' ? 50000 : null,
            'deposit_sewa' => $tipe === 'SEWA' ? 200000 : null, 'min_durasi_hari' => $tipe === 'SEWA' ? 1 : null, 'max_durasi_hari' => $tipe === 'SEWA' ? 14 : null,
            'terima_tukar_tambah' => $tipe === 'TUKAR_TAMBAH', 'stok' => 1, 'safezone_id' => $this->safezoneId(), 'status' => 'AKTIF',
        ])->listing_id;
    }

    protected function saldo(User $u): float
    {
        return (float) Wallet::where('user_id', $u->user_id)->value('saldo');
    }

    protected function isiSaldo(User $u, float $jumlah): void
    {
        app(DompetService::class)->kredit($u->user_id, 'PENYESUAIAN', $jumlah, 'Saldo awal uji');
    }

    protected function order(int $id): object
    {
        return DB::table('orders')->where('order_id', $id)->first();
    }

    /** Pembeli checkout satu listing lewat HTTP; mengembalikan order_id. */
    protected function checkout(User $pembeli, int $listingId, array $cart = [], ?string $voucher = null): int
    {
        $tipe = DB::table('listings')->where('listing_id', $listingId)->value('tipe_layanan');
        $this->actingAs($pembeli)->post('/keranjang', ['listing_id' => $listingId, 'jumlah' => 1] + $cart)->assertSessionHasNoErrors();
        $this->actingAs($pembeli)->post('/keranjang/checkout', ['tipe' => $tipe, 'voucher' => $voucher])->assertSessionHasNoErrors();

        return (int) DB::table('orders')->where('buyer_id', $pembeli->user_id)->max('order_id');
    }

    protected function bayar(User $pembeli, int $orderId): void
    {
        $this->actingAs($pembeli)->post("/pesanan/{$orderId}/bayar", ['metode' => 'VIRTUAL_ACCOUNT', 'bank' => 'BCA'])->assertSessionHasNoErrors();
        $pid = DB::table('payments')->max('payment_id');
        $this->actingAs($pembeli)->post("/pembayaran/{$pid}/simulasi")->assertSessionHas('success');
    }

    /** Penjual menerima, keduanya konfirmasi hadir, pembeli menyatakan lolos. */
    protected function selesaikanSerahTerima(User $pembeli, User $penjual, int $orderId): void
    {
        $this->actingAs($penjual)->post("/pesanan/{$orderId}/respon", [
            'terima' => 1, 'safezone_id' => $this->safezoneId(), 'jadwal' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success');
        $this->actingAs($pembeli)->post("/pesanan/{$orderId}/serah-terima")->assertSessionHas('success');
        $this->actingAs($penjual)->post("/pesanan/{$orderId}/serah-terima")->assertSessionHas('success');
        $this->actingAs($pembeli)->post("/pesanan/{$orderId}/cek", ['hasil' => 'LOLOS'])->assertSessionHas('success');
    }
}

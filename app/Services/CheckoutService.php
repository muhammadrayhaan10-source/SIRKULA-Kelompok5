<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Safezone;
use App\Models\TradeInOffer;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Support\Hitung;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * TRANSAKSI T1 - Pemesanan (header-detail).
 * Mendukung checkout item terpilih dari keranjang maupun direct checkout dari detail produk.
 */
class CheckoutService
{
    /** @return Collection<int, Order> order yang dibuat */
    public function checkout(User $user, string $tipe, ?string $kodeVoucher = null, ?int $safezoneId = null, ?array $selectedItemIds = null): Collection
    {
        return DB::transaction(function () use ($user, $tipe, $kodeVoucher, $safezoneId, $selectedItemIds) {
            if ($selectedItemIds !== null && count($selectedItemIds) === 0) {
                throw new BisnisException('Pilih minimal satu barang untuk di-checkout');
            }

            $cart = Cart::where('user_id', $user->user_id)->firstOrFail();

            $items = CartItem::where('cart_id', $cart->cart_id)
                ->whereHas('listing', fn ($q) => $q->where('tipe_layanan', $tipe))
                ->when($selectedItemIds !== null, fn ($q) => $q->whereIn('cart_item_id', $selectedItemIds))
                ->orderBy('cart_item_id')->get();

            if ($items->isEmpty()) {
                throw new BisnisException('Pilih minimal satu barang yang valid untuk di-checkout');
            }

            // kunci baris barang agar stok tidak diperebutkan checkout lain
            $listings = Listing::whereIn('listing_id', $items->pluck('listing_id'))->lockForUpdate()->get()->keyBy('listing_id');
            $items->each(fn (CartItem $i) => $i->setRelation('listing', $listings[$i->listing_id]));

            $this->validasi($items, $user, $tipe);

            $voucher = null;
            if ($kodeVoucher) {
                $voucher = Voucher::where('kode', strtoupper(trim($kodeVoucher)))->first();
                if (!$voucher) {
                    throw new BisnisException('Kode voucher tidak ditemukan');
                }
            }
            if ($safezoneId && !Safezone::where('safezone_id', $safezoneId)->where('is_verified', true)->exists()) {
                throw new BisnisException('SafeZone tidak valid atau belum terverifikasi');
            }

            $orders = collect();
            $voucherDipakai = false;

            foreach ($items->sortBy(fn ($i) => $i->listing->seller_id)->groupBy(fn ($i) => $i->listing->seller_id) as $sellerId => $rows) {
                $subtotal = $deposit = $potongan = 0.0;
                foreach ($rows as $r) {
                    $subtotal += $r->subtotal_item;
                    $deposit += $r->deposit_item;
                    $potongan += $r->offer ? (float) $r->offer->estimasi_nilai : 0;
                }
                $potongan = min($potongan, $subtotal);

                $diskon = 0.0;
                $voucherOrder = null;
                if ($voucher && !$voucherDipakai) {
                    $diskon = Hitung::diskonVoucher($voucher, $tipe, $subtotal - $potongan);
                    if ($diskon > 0) {
                        $voucherDipakai = true;
                        $voucherOrder = $voucher;
                    }
                }

                $biaya = Hitung::biayaLayanan($subtotal - $potongan);

                // header
                $order = Order::create([
                    'kode_order' => 'TMP-' . uniqid(), 'buyer_id' => $user->user_id, 'seller_id' => $sellerId,
                    'voucher_id' => $voucherOrder?->voucher_id, 'subtotal' => $subtotal, 'potongan_tukar_tambah' => $potongan,
                    'total_deposit' => $deposit, 'diskon_voucher' => $diskon, 'biaya_layanan' => $biaya,
                    'total_bayar' => ($subtotal - $potongan) - $diskon + $biaya + $deposit,
                    'safezone_id' => $safezoneId ?: $rows->first()->listing->safezone_id,
                ]);
                $order->update(['kode_order' => sprintf('SRK-%s-%05d', now()->year, $order->order_id)]);

                // detail + reservasi stok
                foreach ($rows as $r) {
                    $l = $r->listing;
                    $sewa = $l->tipe_layanan === 'SEWA';
                    OrderItem::create([
                        'order_id' => $order->order_id, 'listing_id' => $l->listing_id, 'tipe_layanan' => $l->tipe_layanan,
                        'harga_satuan' => $sewa ? $l->harga_sewa_per_hari : $l->harga, 'jumlah' => $r->jumlah,
                        'tgl_sewa_mulai' => $r->tgl_sewa_mulai, 'tgl_sewa_selesai' => $r->tgl_sewa_selesai,
                        'durasi_hari' => $r->durasi_hari, 'deposit' => $r->deposit_item, 'offer_id' => $r->offer_id,
                        'subtotal' => $r->subtotal_item,
                    ]);

                    if (!$sewa) {
                        $l->stok -= $r->jumlah;
                        if ($l->stok <= 0) {
                            $l->status = 'TERJUAL';
                        }
                        $l->save();
                    }
                }

                if ($voucherOrder) {
                    VoucherUsage::create(['voucher_id' => $voucherOrder->voucher_id, 'user_id' => $user->user_id, 'order_id' => $order->order_id]);
                    $voucherOrder->increment('terpakai');
                }

                $orders->push($order);
            }

            if ($voucher && !$voucherDipakai) {
                throw new BisnisException('Voucher tidak dapat dipakai untuk pesanan ini (periksa masa berlaku, kuota, dan minimal belanja)');
            }

            // Hanya hapus barang yang dicentang; barang lainnya tetap tersimpan di keranjang
            CartItem::whereIn('cart_item_id', $items->pluck('cart_item_id'))->delete();

            return $orders;
        });
    }

    /** Direct checkout langsung dari halaman detail produk untuk semua layanan */
    public function checkoutLangsung(User $user, Listing $listingTarget, array $data): Order
    {
        return DB::transaction(function () use ($user, $listingTarget, $data) {
            $l = Listing::where('listing_id', $listingTarget->listing_id)->lockForUpdate()->firstOrFail();

            if ($l->status !== 'AKTIF') {
                throw new BisnisException('Barang ini sedang tidak tersedia');
            }
            if ((int) $l->seller_id === (int) $user->user_id) {
                throw new BisnisException('Anda tidak dapat membeli / menyewa barang milik sendiri');
            }

            $jumlah = max(1, (int) ($data['jumlah'] ?? 1));
            $sewa = $l->tipe_layanan === 'SEWA';
            $mulai = $selesai = null;
            $durasi = null;
            $deposit = 0.0;

            if ($sewa) {
                if (empty($data['tgl_sewa_mulai']) || empty($data['tgl_sewa_selesai'])) {
                    throw new BisnisException('Tanggal mulai dan selesai sewa wajib diisi');
                }
                $mulai = Carbon::parse($data['tgl_sewa_mulai'])->startOfDay();
                $selesai = Carbon::parse($data['tgl_sewa_selesai'])->startOfDay();
                if ($selesai->lt($mulai) || $mulai->lt(today())) {
                    throw new BisnisException('Rentang tanggal sewa tidak valid');
                }
                $durasi = Hitung::durasi($mulai, $selesai);
                if ($durasi < ($l->min_durasi_hari ?? 1) || $durasi > ($l->max_durasi_hari ?? 365)) {
                    throw new BisnisException('Durasi sewa di luar batas yang ditentukan penjual');
                }
                if (Hitung::bentrokSewa($l->listing_id, $mulai, $selesai) + $jumlah > $l->stok) {
                    throw new BisnisException('Jadwal sewa bentrok dengan penyewa lain');
                }
                $hargaSatuan = (float) $l->harga_sewa_per_hari;
                $subtotal = $hargaSatuan * $durasi * $jumlah;
                $deposit = (float) ($l->deposit_sewa ?? 0) * $jumlah;
            } else {
                if ($jumlah > $l->stok) {
                    throw new BisnisException('Stok barang tidak mencukupi');
                }
                $hargaSatuan = (float) $l->harga;
                $subtotal = $hargaSatuan * $jumlah;
            }

            $offerId = !empty($data['offer_id']) ? (int) $data['offer_id'] : null;
            $potongan = 0.0;
            $tipeOrder = $offerId ? 'TUKAR_TAMBAH' : $l->tipe_layanan;

            if ($offerId) {
                $offer = TradeInOffer::find($offerId);
                if (!$offer || $offer->status !== 'DITERIMA' || (int) $offer->buyer_id !== (int) $user->user_id || (int) $offer->listing_id !== (int) $l->listing_id) {
                    throw new BisnisException('Penawaran tukar tambah tidak valid atau belum diterima penjual');
                }
                $potongan = min((float) $offer->estimasi_nilai, $subtotal);
            } elseif ($l->tipe_layanan === 'TUKAR_TAMBAH') {
                throw new BisnisException('Barang tukar tambah memerlukan penawaran yang sudah diterima');
            }

            $kodeVoucher = trim((string) ($data['voucher'] ?? ''));
            $voucher = null;
            $diskon = 0.0;
            if ($kodeVoucher !== '') {
                $voucher = Voucher::where('kode', strtoupper($kodeVoucher))->first();
                if (!$voucher) {
                    throw new BisnisException('Kode voucher tidak ditemukan');
                }
                $diskon = Hitung::diskonVoucher($voucher, $tipeOrder, $subtotal - $potongan);
                if ($diskon <= 0) {
                    throw new BisnisException('Voucher tidak dapat dipakai untuk pesanan ini');
                }
            }

            $safezoneId = !empty($data['safezone_id']) ? (int) $data['safezone_id'] : null;
            if ($safezoneId && !Safezone::where('safezone_id', $safezoneId)->where('is_verified', true)->exists()) {
                throw new BisnisException('SafeZone tidak valid atau belum terverifikasi');
            }

            $biaya = Hitung::biayaLayanan($subtotal - $potongan);

            $order = Order::create([
                'kode_order' => 'TMP-' . uniqid(), 'buyer_id' => $user->user_id, 'seller_id' => $l->seller_id,
                'voucher_id' => $voucher?->voucher_id, 'subtotal' => $subtotal, 'potongan_tukar_tambah' => $potongan,
                'total_deposit' => $deposit, 'diskon_voucher' => $diskon, 'biaya_layanan' => $biaya,
                'total_bayar' => ($subtotal - $potongan) - $diskon + $biaya + $deposit,
                'safezone_id' => $safezoneId ?: $l->safezone_id,
            ]);
            $order->update(['kode_order' => sprintf('SRK-%s-%05d', now()->year, $order->order_id)]);

            OrderItem::create([
                'order_id' => $order->order_id, 'listing_id' => $l->listing_id, 'tipe_layanan' => $tipeOrder,
                'harga_satuan' => $hargaSatuan, 'jumlah' => $jumlah,
                'tgl_sewa_mulai' => $mulai?->toDateString(), 'tgl_sewa_selesai' => $selesai?->toDateString(),
                'durasi_hari' => $durasi, 'deposit' => $deposit, 'offer_id' => $offerId,
                'subtotal' => $subtotal,
            ]);

            if (!$sewa) {
                $l->stok -= $jumlah;
                if ($l->stok <= 0) {
                    $l->status = 'TERJUAL';
                }
                $l->save();
            }

            if ($voucher) {
                VoucherUsage::create(['voucher_id' => $voucher->voucher_id, 'user_id' => $user->user_id, 'order_id' => $order->order_id]);
                $voucher->increment('terpakai');
            }

            return $order;
        });
    }

    private function validasi(Collection $items, User $user, string $tipe): void
    {
        foreach ($items as $i) {
            $l = $i->listing;

            if ($l->status !== 'AKTIF') {
                throw new BisnisException('Ada barang terpilih yang sudah tidak tersedia');
            }
            if ((int) $l->seller_id === (int) $user->user_id) {
                throw new BisnisException('Anda tidak dapat membeli barang milik sendiri');
            }

            if ($l->tipe_layanan !== 'SEWA' && $i->jumlah > $l->stok) {
                throw new BisnisException('Stok barang tidak mencukupi');
            }

            if ($l->tipe_layanan === 'SEWA') {
                if (!$i->tgl_sewa_mulai || !$i->tgl_sewa_selesai || $i->tgl_sewa_selesai->lt($i->tgl_sewa_mulai) || $i->tgl_sewa_mulai->lt(today())) {
                    throw new BisnisException('Tanggal sewa belum diisi dengan benar');
                }
                $durasi = Hitung::durasi($i->tgl_sewa_mulai, $i->tgl_sewa_selesai);
                if ($durasi < ($l->min_durasi_hari ?? 1) || $durasi > ($l->max_durasi_hari ?? 365)) {
                    throw new BisnisException('Durasi sewa di luar batas yang ditentukan penjual');
                }
                if (Hitung::bentrokSewa($l->listing_id, $i->tgl_sewa_mulai, $i->tgl_sewa_selesai) + $i->jumlah > $l->stok) {
                    throw new BisnisException('Jadwal sewa bentrok dengan penyewa lain');
                }
            }

            if ($i->offer_id) {
                $o = $i->offer;
                if (!$o || $o->status !== 'DITERIMA' || (int) $o->buyer_id !== (int) $user->user_id) {
                    throw new BisnisException('Penawaran tukar tambah belum diterima penjual');
                }
            } elseif ($tipe === 'TUKAR_TAMBAH') {
                throw new BisnisException('Barang tukar tambah memerlukan penawaran yang sudah diterima');
            }
        }
    }
}

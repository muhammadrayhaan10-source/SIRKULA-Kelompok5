<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\CartItem;
use App\Models\Listing;
use App\Models\TradeInOffer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class KeranjangService
{
    /** Menambah barang ke keranjang dengan validasi aturan bisnis; satu barang satu baris (diganti bila sudah ada). */
    public function tambah(User $user, Listing $listing, array $data): CartItem
    {
        if ($listing->status !== 'AKTIF') {
            throw new BisnisException('Barang tidak tersedia');
        }
        if ((int) $listing->seller_id === (int) $user->user_id) {
            throw new BisnisException('Anda tidak dapat membeli / menyewa barang milik sendiri');
        }

        $jumlah = max(1, (int) ($data['jumlah'] ?? 1));
        if ($listing->tipe_layanan !== 'SEWA' && $jumlah > $listing->stok) {
            throw new BisnisException('Jumlah melebihi stok tersedia');
        }

        $mulai = $selesai = null;
        if ($listing->tipe_layanan === 'SEWA') {
            $mulai = $data['tgl_sewa_mulai'] ?? null;
            $selesai = $data['tgl_sewa_selesai'] ?? null;
            if (!$mulai || !$selesai) {
                throw new BisnisException('Tanggal mulai dan selesai sewa wajib diisi');
            }
            if ($selesai < $mulai || $mulai < now()->toDateString()) {
                throw new BisnisException('Rentang tanggal sewa tidak valid');
            }
        }

        $offerId = $data['offer_id'] ?? null;
        if ($offerId) {
            $offer = TradeInOffer::find($offerId);
            if (!$offer || $offer->status !== 'DITERIMA' || (int) $offer->buyer_id !== (int) $user->user_id || (int) $offer->listing_id !== (int) $listing->listing_id) {
                throw new BisnisException('Penawaran tukar tambah tidak valid atau belum diterima penjual');
            }
        }

        return DB::transaction(function () use ($user, $listing, $jumlah, $mulai, $selesai, $offerId) {
            $cart = $user->cart;
            CartItem::where('cart_id', $cart->cart_id)->where('listing_id', $listing->listing_id)->delete();

            return CartItem::create([
                'cart_id' => $cart->cart_id, 'listing_id' => $listing->listing_id, 'jumlah' => $jumlah,
                'tgl_sewa_mulai' => $mulai, 'tgl_sewa_selesai' => $selesai, 'offer_id' => $offerId,
            ]);
        });
    }
}

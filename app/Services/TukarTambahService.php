<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\Listing;
use App\Models\Notifikasi;
use App\Models\TradeInOffer;
use App\Models\User;
use App\Support\Hitung;
use Illuminate\Support\Facades\DB;

/**
 * TRANSAKSI T4 - Penawaran tukar tambah: diajukan pembeli (merujuk listing), ditanggapi penjual
 * (MENUNGGU -> DITERIMA / DITOLAK / DIBATALKAN / KEDALUWARSA). Penawaran yang diterima menjadi potongan harga saat checkout (T1).
 */
class TukarTambahService
{
    public function ajukan(User $pembeli, int $listingId, array $data): TradeInOffer
    {
        return DB::transaction(function () use ($pembeli, $listingId, $data) {
            $l = Listing::find($listingId);
            if (!$l || $l->status !== 'AKTIF') {
                throw new BisnisException('Barang tidak ditemukan atau tidak aktif');
            }
            if ((int) $l->seller_id === (int) $pembeli->user_id) {
                throw new BisnisException('Anda tidak dapat menawar barang milik sendiri');
            }
            if ($l->tipe_layanan === 'SEWA' || ($l->tipe_layanan === 'PRELOVED' && !$l->terima_tukar_tambah)) {
                throw new BisnisException('Barang ini tidak menerima tukar tambah');
            }
            if (($data['estimasi_nilai'] ?? 0) <= 0) {
                throw new BisnisException('Estimasi nilai barang tukar harus lebih dari 0');
            }
            if (TradeInOffer::where('listing_id', $listingId)->where('buyer_id', $pembeli->user_id)->where('status', 'MENUNGGU')->exists()) {
                throw new BisnisException('Anda masih memiliki penawaran yang menunggu untuk barang ini');
            }

            $offer = TradeInOffer::create($data + [
                'listing_id' => $listingId, 'buyer_id' => $pembeli->user_id,
                'selisih_bayar' => Hitung::selisihTukarTambah($l->harga, (float) $data['estimasi_nilai']),
            ]);

            Notifikasi::kirim($l->seller_id, 'Penawaran tukar tambah baru',
                'Ada penawaran "' . mb_substr($offer->nama_barang_tukar, 0, 60) . '" untuk "' . mb_substr($l->judul, 0, 60) . '".', 'TRANSAKSI', $offer->offer_id);

            return $offer;
        });
    }

    public function tanggapi(User $penjual, int $offerId, bool $terima, ?string $catatan): TradeInOffer
    {
        return DB::transaction(function () use ($penjual, $offerId, $terima, $catatan) {
            $offer = TradeInOffer::with('listing')->lockForUpdate()->find($offerId);
            if (!$offer || (int) $offer->listing->seller_id !== (int) $penjual->user_id) {
                throw new BisnisException('Penawaran tidak ditemukan');
            }
            if ($offer->status !== 'MENUNGGU') {
                throw new BisnisException('Penawaran ini sudah ditanggapi');
            }

            $offer->update(['status' => $terima ? 'DITERIMA' : 'DITOLAK', 'catatan_penjual' => $catatan, 'responded_at' => now()]);

            Notifikasi::kirim($offer->buyer_id, $terima ? 'Penawaran tukar tambah diterima' : 'Penawaran tukar tambah ditolak',
                'Penawaran Anda untuk "' . $offer->listing->judul . '" ' . ($terima ? 'diterima. Silakan lanjut ke keranjang.' : 'ditolak penjual.'), 'TRANSAKSI', $offerId);

            return $offer;
        });
    }

    public function batal(User $pembeli, int $offerId): void
    {
        $n = TradeInOffer::where('offer_id', $offerId)->where('buyer_id', $pembeli->user_id)->where('status', 'MENUNGGU')
            ->update(['status' => 'DIBATALKAN', 'responded_at' => now()]);

        if (!$n) {
            throw new BisnisException('Penawaran tidak dapat dibatalkan.');
        }
    }
}

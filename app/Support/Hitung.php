<?php

namespace App\Support;

use App\Models\OrderItem;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Rumus bisnis SIRKULA (durasi sewa, biaya layanan, diskon voucher, denda, dll). */
class Hitung
{
    /** Durasi sewa inklusif: 4 s.d. 8 April = 5 hari. */
    public static function durasi($mulai, $selesai): int
    {
        return (int) Carbon::parse($mulai)->startOfDay()->diffInDays(Carbon::parse($selesai)->startOfDay()) + 1;
    }

    /** Biaya layanan & asuransi: 2% dari nilai dasar, minimal Rp2.000, maksimal Rp20.000 (0 bila dasar 0). */
    public static function biayaLayanan(float $dasar): float
    {
        if ($dasar <= 0) {
            return 0;
        }

        return (float) min(max(round($dasar * 0.02), 2000), 20000);
    }

    /** Selisih bayar tukar tambah (tidak pernah negatif). */
    public static function selisihTukarTambah(float $harga, float $estimasi): float
    {
        return max($harga - $estimasi, 0);
    }

    /** Diskon voucher; 0 bila voucher tidak valid untuk layanan / nilai dasar tersebut. */
    public static function diskonVoucher(?Voucher $v, string $tipe, float $dasar): float
    {
        if (!$v || !$v->is_aktif || now()->lt($v->mulai_berlaku) || now()->gt($v->akhir_berlaku)
            || $v->terpakai >= $v->kuota || $dasar < $v->min_belanja
            || !in_array($v->berlaku_untuk, ['SEMUA', $tipe], true)) {
            return 0;
        }

        $diskon = $v->tipe_diskon === 'PERSEN' ? round($dasar * $v->nilai_diskon / 100) : (float) $v->nilai_diskon;
        if ($v->tipe_diskon === 'PERSEN' && $v->maks_diskon > 0) {
            $diskon = min($diskon, $v->maks_diskon);
        }

        return (float) min($diskon, $dasar);
    }

    /** Denda sewa terlambat = hari terlambat x tarif/hari x jumlah, dibatasi sebesar deposit. */
    public static function denda(OrderItem $item, $tglKembali): float
    {
        $telat = max((int) Carbon::parse($item->tgl_sewa_selesai)->startOfDay()->diffInDays(Carbon::parse($tglKembali)->startOfDay(), false), 0);

        return (float) min($telat * $item->harga_satuan * $item->jumlah, $item->deposit);
    }

    /** Biaya admin penarikan dana ke e-wallet. */
    public static function biayaTarik(): float
    {
        return 2500;
    }

    /** Jumlah unit yang sudah dibooking pada rentang tanggal yang beririsan (Query Builder). */
    public static function bentrokSewa(int $listingId, $mulai, $selesai): int
    {
        return (int) DB::table('order_items as oi')
            ->join('orders as o', 'o.order_id', '=', 'oi.order_id')
            ->where('oi.listing_id', $listingId)
            ->where('oi.tipe_layanan', 'SEWA')
            ->whereNotIn('o.status', ['DIBATALKAN', 'SELESAI'])
            ->whereDate('oi.tgl_sewa_mulai', '<=', $selesai)
            ->whereDate('oi.tgl_sewa_selesai', '>=', $mulai)
            ->sum('oi.jumlah');
    }
}

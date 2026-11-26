<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/**
 * LAPORAN / REKAP dengan Query Builder (join, groupBy, fungsi agregat).
 * Hanya menghitung order berstatus SELESAI pada rentang tanggal.
 */
class LaporanService
{
    /** Basis: order SELESAI pada rentang tanggal. */
    private function dasar($dari, $sampai)
    {
        return DB::table('orders as o')->where('o.status', 'SELESAI')->whereDate('o.created_at', '>=', $dari)->whereDate('o.created_at', '<=', $sampai);
    }

    /** Rekap per jenis layanan (join subquery jenis layanan per order, groupBy, COUNT/SUM). */
    public function perLayanan($dari, $sampai): Collection
    {
        $jenis = DB::table('order_items')->selectRaw('order_id, MIN(tipe_layanan) as tipe_layanan')->groupBy('order_id');

        return $this->dasar($dari, $sampai)
            ->joinSub($jenis, 't', 't.order_id', '=', 'o.order_id')
            ->selectRaw('t.tipe_layanan, COUNT(*) as jumlah_order, SUM(o.subtotal) as total_subtotal, SUM(o.diskon_voucher) as total_diskon, SUM(o.biaya_layanan) as pendapatan_platform, SUM(o.total_bayar) as total_dibayar')
            ->groupBy('t.tipe_layanan')->orderByDesc('total_dibayar')->get();
    }

    /** Rekap per kategori barang (join order_items, listings, categories). */
    public function perKategori($dari, $sampai): Collection
    {
        return $this->dasar($dari, $sampai)
            ->join('order_items as oi', 'oi.order_id', '=', 'o.order_id')
            ->join('listings as l', 'l.listing_id', '=', 'oi.listing_id')
            ->join('categories as c', 'c.category_id', '=', 'l.category_id')
            ->selectRaw('c.nama_kategori, COUNT(DISTINCT o.order_id) as jumlah_order, SUM(oi.jumlah) as jumlah_unit, SUM(oi.subtotal) as nilai')
            ->groupBy('c.category_id', 'c.nama_kategori')->orderByDesc('nilai')->get();
    }

    /** Penjual terbaik: total pendapatan (subtotal - potongan tukar tambah) dan jumlah transaksi. */
    public function topPenjual($dari, $sampai, int $limit = 5): Collection
    {
        return $this->dasar($dari, $sampai)
            ->join('users as u', 'u.user_id', '=', 'o.seller_id')
            ->selectRaw('u.nama, COUNT(*) as jumlah_order, SUM(o.subtotal - o.potongan_tukar_tambah) as pendapatan')
            ->groupBy('u.user_id', 'u.nama')->orderByDesc('pendapatan')->limit($limit)->get();
    }

    /** Nilai transaksi per bulan (untuk grafik dashboard). */
    public function perBulan(): Collection
    {
        return DB::table('orders')->where('status', 'SELESAI')
            ->selectRaw("to_char(created_at, 'YYYY-MM') as bulan, COUNT(*) as jumlah_order, SUM(total_bayar) as total_dibayar")
            ->groupByRaw("to_char(created_at, 'YYYY-MM')")->orderBy('bulan')->get();
    }
}

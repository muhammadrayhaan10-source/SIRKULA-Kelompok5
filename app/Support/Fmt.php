<?php

namespace App\Support;

use Carbon\Carbon;

/** Pemformat tampilan: rupiah, tanggal, label status, dan lencana warna. */
class Fmt
{
    public static function rp($n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    public static function tgl($d, string $format = 'd M Y'): string
    {
        return $d ? Carbon::parse($d)->locale('id')->translatedFormat($format) : '-';
    }

    public static function tglJam($d): string
    {
        return $d ? Carbon::parse($d)->locale('id')->translatedFormat('d M Y, H:i') : '-';
    }

    public static function tipe(?string $t): string
    {
        return match ($t) {
            'PRELOVED' => 'Preloved',
            'TUKAR_TAMBAH' => 'Tukar Tambah',
            'SEWA' => 'Sewa Barang',
            default => (string) $t,
        };
    }

    public static function label(?string $s): string
    {
        return ucwords(strtolower(str_replace('_', ' ', (string) $s)));
    }

    /** Warna badge Bootstrap untuk berbagai status di SIRKULA. */
    public static function warna(?string $s): string
    {
        return match ($s) {
            'AKTIF', 'SELESAI', 'BERHASIL', 'DITERIMA', 'LOLOS', 'DILEPAS_KE_PENJUAL', 'BAIK', 'MASUK', 'DIKEMBALIKAN_KE_PEMBELI' => 'success',
            'MENUNGGU', 'MENUNGGU_PEMBAYARAN', 'PENDING', 'DIPROSES', 'DRAFT', 'TERBUKA', 'BELUM_DICEK', 'DITAHAN', 'TINGGI' => 'warning',
            'DIBAYAR', 'MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN', 'DISEWA', 'SEDANG' => 'info',
            'DIBATALKAN', 'DITOLAK', 'GAGAL', 'KEDALUWARSA', 'SENGKETA', 'TIDAK_LOLOS', 'TERLAMBAT', 'SUSPEND', 'NONAKTIF', 'KELUAR', 'REFUND', 'BERMASALAH' => 'danger',
            default => 'secondary',
        };
    }

    public static function badge(?string $s, ?string $teks = null): string
    {
        return '<span class="badge bg-' . self::warna($s) . '">' . e($teks ?? self::label($s)) . '</span>';
    }

    /** URL gambar listing; jatuh ke gambar produk bawaan template bila belum ada foto. */
    public static function gambar(?string $url): string
    {
        if (!$url) {
            return asset('img/product/large/product-1.webp');
        }
        return str_starts_with($url, 'http') || str_starts_with($url, '/') ? $url : asset($url);
    }
}

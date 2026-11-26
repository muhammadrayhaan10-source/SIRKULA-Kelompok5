<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\Listing;
use App\Models\Notifikasi;
use App\Models\PengajuanListing;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * TRANSAKSI T2 - Pengajuan listing (alur status dua role):
 *   pengguna (Role 2) mengajukan -> admin (Role 1) menyetujui / menolak
 *   -> status data master listing berubah menjadi AKTIF / DITOLAK.
 */
class PengajuanListingService
{
    public function ajukan(User $penjual, int $listingId): PengajuanListing
    {
        return DB::transaction(function () use ($penjual, $listingId) {
            $l = Listing::where('listing_id', $listingId)->where('seller_id', $penjual->user_id)->lockForUpdate()->first();
            if (!$l) {
                throw new BisnisException('Listing tidak ditemukan');
            }
            if (!in_array($l->status, ['DRAFT', 'DITOLAK', 'NONAKTIF'], true) || PengajuanListing::where('listing_id', $listingId)->where('status', 'MENUNGGU')->exists()) {
                throw new BisnisException('Listing ini tidak dapat diajukan (sudah diajukan atau sedang aktif)');
            }

            $l->update(['status' => 'DIAJUKAN']);
            $p = PengajuanListing::create(['listing_id' => $listingId, 'diajukan_oleh' => $penjual->user_id]);

            foreach (User::whereHas('role', fn ($q) => $q->where('kode', 'ADMIN'))->pluck('user_id') as $adminId) {
                Notifikasi::kirim($adminId, 'Pengajuan listing baru', 'Listing "' . mb_substr($l->judul, 0, 80) . '" menunggu peninjauan.', 'SISTEM', $p->pengajuan_id);
            }

            return $p;
        });
    }

    public function tinjau(User $admin, int $pengajuanId, bool $setuju, ?string $catatan): PengajuanListing
    {
        return DB::transaction(function () use ($admin, $pengajuanId, $setuju, $catatan) {
            $p = PengajuanListing::with('listing')->lockForUpdate()->find($pengajuanId);
            if (!$p) {
                throw new BisnisException('Pengajuan tidak ditemukan');
            }
            if ($p->status !== 'MENUNGGU') {
                throw new BisnisException('Pengajuan ini sudah ditinjau');
            }
            if (!$setuju && !$catatan) {
                throw new BisnisException('Alasan penolakan wajib diisi');
            }

            $p->update(['status' => $setuju ? 'DISETUJUI' : 'DITOLAK', 'ditinjau_oleh' => $admin->user_id, 'catatan_admin' => $catatan, 'ditinjau_at' => now()]);
            $p->listing->update(['status' => $setuju ? 'AKTIF' : 'DITOLAK']);

            Notifikasi::kirim($p->diajukan_oleh, $setuju ? 'Listing disetujui' : 'Listing ditolak',
                'Listing "' . mb_substr($p->listing->judul, 0, 80) . '" ' . ($setuju ? 'sekarang tayang di katalog.' : 'ditolak: ' . $catatan), 'SISTEM', $p->listing_id);

            return $p;
        });
    }
}

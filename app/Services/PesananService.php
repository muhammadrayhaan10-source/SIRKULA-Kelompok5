<?php

namespace App\Services;

use App\Exceptions\BisnisException;
use App\Models\Escrow;
use App\Models\Handover;
use App\Models\Listing;
use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\RentalReturn;
use App\Models\Review;
use App\Models\Safezone;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherUsage;
use App\Support\Hitung;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Alur pesanan setelah checkout:
 *   pembayaran (VA/QRIS) -> escrow -> respon penjual -> serah terima di SafeZone -> pengecekan
 *   (T3) -> selesai / sengketa; sewa: berjalan -> pengembalian (T5).
 * Semua method memakai DB::transaction() dan melempar BisnisException untuk pelanggaran aturan.
 */
class PesananService
{
    public function __construct(private DompetService $dompet)
    {
    }

    // ------------------------------------------------------------------ pembayaran

    /** Membuat tagihan Virtual Account / QRIS. */
    public function buatPembayaran(User $pembeli, int $orderId, string $metode, ?string $bank): Payment
    {
        return DB::transaction(function () use ($pembeli, $orderId, $metode, $bank) {
            $order = Order::where('order_id', $orderId)->where('buyer_id', $pembeli->user_id)->lockForUpdate()->first();
            if (!$order) {
                throw new BisnisException('Pesanan tidak ditemukan');
            }
            if ($order->status !== 'MENUNGGU_PEMBAYARAN') {
                throw new BisnisException('Pesanan ini tidak sedang menunggu pembayaran');
            }
            if (!in_array($metode, ['VIRTUAL_ACCOUNT', 'QRIS'], true)) {
                throw new BisnisException('Metode pembayaran tidak dikenal');
            }

            $va = $qr = null;
            if ($metode === 'VIRTUAL_ACCOUNT') {
                $prefix = ['BCA' => '80777', 'BNI' => '8808', 'MANDIRI' => '88908', 'PERMATA' => '8528', 'BRI' => '26215'][$bank] ?? null;
                if (!$prefix) {
                    throw new BisnisException('Pilih bank untuk Virtual Account');
                }
                $va = $prefix . str_pad((string) $order->order_id, 6, '0', STR_PAD_LEFT) . str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
                $exp = now()->addHours(24);
            } else {
                $bank = null;
                $qr = 'SIRKULA-QRIS|' . $order->kode_order . '|' . (int) $order->total_bayar;
                $exp = now()->addMinutes(15);
            }

            // tagihan lama yang masih pending dianggap digantikan
            Payment::where('order_id', $order->order_id)->where('status', 'PENDING')->update(['status' => 'KEDALUWARSA']);

            return Payment::create([
                'order_id' => $order->order_id, 'metode' => $metode, 'bank' => $bank, 'nomor_va' => $va, 'qr_payload' => $qr,
                'referensi_gateway' => (string) \Illuminate\Support\Str::uuid(), 'jumlah' => $order->total_bayar, 'kedaluwarsa_at' => $exp,
            ]);
        });
    }

    /** Tagihan lunas (di produksi dipanggil webhook bank): order DIBAYAR dan dana ditahan di escrow. */
    public function konfirmasiPembayaran(int $paymentId): Payment
    {
        return DB::transaction(function () use ($paymentId) {
            $pay = Payment::lockForUpdate()->find($paymentId);
            $order = $pay ? Order::lockForUpdate()->find($pay->order_id) : null;
            if (!$pay) {
                throw new BisnisException('Pembayaran tidak ditemukan');
            }
            if ($pay->status !== 'PENDING' || $order->status !== 'MENUNGGU_PEMBAYARAN') {
                throw new BisnisException('Tagihan ini sudah tidak dapat dibayar');
            }
            if ($pay->kedaluwarsa_at->lt(now())) {
                throw new BisnisException('Tagihan pembayaran sudah kedaluwarsa');
            }

            $pay->update(['status' => 'BERHASIL', 'dibayar_at' => now()]);
            $this->ubahStatus($order, 'DIBAYAR');
            Escrow::create([
                'order_id' => $order->order_id, 'payment_id' => $pay->payment_id,
                'jumlah_ditahan' => $order->total_bayar - $order->total_deposit, 'deposit_ditahan' => $order->total_deposit,
                'ditahan_at' => now(),
            ]);

            return $pay;
        });
    }

    // ------------------------------------------------------------------ pembatalan & refund

    /** Pembeli membatalkan (hanya sebelum penjual menerima). */
    public function batalkan(User $pembeli, int $orderId): Order
    {
        return DB::transaction(function () use ($pembeli, $orderId) {
            $order = Order::where('order_id', $orderId)->where('buyer_id', $pembeli->user_id)->lockForUpdate()->first();
            if (!$order) {
                throw new BisnisException('Pesanan tidak ditemukan');
            }
            if (!in_array($order->status, ['MENUNGGU_PEMBAYARAN', 'DIBAYAR'], true)) {
                throw new BisnisException('Pesanan sudah diproses penjual dan tidak dapat dibatalkan, hubungi CS Sirkula bila ada kendala');
            }

            return $this->refund($order, 'Dibatalkan pembeli');
        });
    }

    /** Membatalkan order; bila sudah dibayar seluruh total dikembalikan ke saldo pembeli. */
    public function refund(Order $order, string $alasan): Order
    {
        return DB::transaction(function () use ($order, $alasan) {
            $escrow = Escrow::where('order_id', $order->order_id)->lockForUpdate()->first();

            if ($escrow && $escrow->status === 'DITAHAN') {
                $this->dompet->kredit($order->buyer_id, 'REFUND', $order->total_bayar, 'Refund pesanan: ' . $alasan, $order->order_id);
                $escrow->update(['status' => 'DIKEMBALIKAN_KE_PEMBELI', 'dilepas_at' => now()]);
                Payment::where('order_id', $order->order_id)->where('status', 'BERHASIL')->update(['status' => 'REFUND']);
            } else {
                Payment::where('order_id', $order->order_id)->where('status', 'PENDING')->update(['status' => 'KEDALUWARSA']);
            }

            $this->ubahStatus($order, 'DIBATALKAN', ['catatan' => mb_substr($alasan, 0, 255)]);

            return $order;
        });
    }

    // ------------------------------------------------------------------ respon penjual & serah terima (T3)

    /** Penjual menerima (SafeZone + jadwal) atau menolak pesanan yang sudah dibayar. */
    public function respon(User $penjual, int $orderId, bool $terima, ?int $safezoneId, ?string $jadwal, ?string $alasan): Order
    {
        return DB::transaction(function () use ($penjual, $orderId, $terima, $safezoneId, $jadwal, $alasan) {
            $order = Order::where('order_id', $orderId)->where('seller_id', $penjual->user_id)->lockForUpdate()->first();
            if (!$order) {
                throw new BisnisException('Pesanan tidak ditemukan');
            }
            if ($order->status !== 'DIBAYAR') {
                throw new BisnisException('Pesanan ini tidak sedang menunggu tanggapan penjual');
            }

            if (!$terima) {
                return $this->refund($order, 'Ditolak penjual' . ($alasan ? ': ' . $alasan : ''));
            }

            if (!$safezoneId || !Safezone::where('safezone_id', $safezoneId)->where('is_verified', true)->exists()) {
                throw new BisnisException('Pilih SafeZone terverifikasi untuk serah terima');
            }
            if (!$jadwal || Carbon::parse($jadwal)->lte(now())) {
                throw new BisnisException('Jadwal serah terima harus di waktu yang akan datang');
            }

            $this->ubahStatus($order, 'MENUNGGU_SERAH_TERIMA', ['safezone_id' => $safezoneId, 'jadwal_serah_terima' => $jadwal]);
            Handover::create(['order_id' => $order->order_id, 'safezone_id' => $safezoneId, 'jenis' => 'SERAH_TERIMA', 'jadwal' => $jadwal]);

            return $order;
        });
    }

    /** Pembeli / penjual menekan "Saya sudah di SafeZone"; bila keduanya sudah, order masuk tahap DIPERIKSA. */
    public function konfirmasiSerahTerima(User $user, int $orderId): Handover
    {
        return DB::transaction(function () use ($user, $orderId) {
            $order = Order::lockForUpdate()->find($orderId);
            if (!$order || !in_array((int) $user->user_id, [(int) $order->buyer_id, (int) $order->seller_id], true)) {
                throw new BisnisException('Pesanan tidak ditemukan');
            }
            if ($order->status !== 'MENUNGGU_SERAH_TERIMA') {
                throw new BisnisException('Pesanan ini tidak sedang menunggu serah terima');
            }

            $h = Handover::where('order_id', $orderId)->where('jenis', 'SERAH_TERIMA')->latest('handover_id')->firstOrFail();
            $h->update((int) $user->user_id === (int) $order->buyer_id ? ['dikonfirmasi_pembeli' => true] : ['dikonfirmasi_penjual' => true]);

            if ($h->dikonfirmasi_pembeli && $h->dikonfirmasi_penjual) {
                $h->update(['dikonfirmasi_at' => now()]);
                $this->ubahStatus($order, 'DIPERIKSA');
            }

            return $h;
        });
    }

    /**
     * TRANSAKSI T3 - Serah terima & pengecekan barang oleh pembeli.
     * LOLOS: dana dilepas ke penjual (saldo bertambah); sewa: deposit tetap ditahan, order BERJALAN.
     * TIDAK_LOLOS: order & escrow SENGKETA dan tiket bantuan dibuat otomatis.
     */
    public function hasilPengecekan(User $pembeli, int $orderId, string $hasil, ?string $catatan): Order
    {
        if (!in_array($hasil, ['LOLOS', 'TIDAK_LOLOS'], true)) {
            throw new BisnisException('Hasil pengecekan tidak valid');
        }

        return DB::transaction(function () use ($pembeli, $orderId, $hasil, $catatan) {
            $order = Order::where('order_id', $orderId)->where('buyer_id', $pembeli->user_id)->lockForUpdate()->first();
            if (!$order) {
                throw new BisnisException('Pesanan tidak ditemukan');
            }
            if ($order->status !== 'DIPERIKSA') {
                throw new BisnisException('Pesanan ini belum / tidak sedang dalam tahap pengecekan barang');
            }

            Handover::where('order_id', $orderId)->where('jenis', 'SERAH_TERIMA')
                ->update(['hasil_cek' => $hasil, 'catatan_cek' => $catatan, 'dicek_oleh' => $pembeli->user_id]);

            if ($hasil === 'LOLOS') {
                $this->dompet->kredit($order->seller_id, 'PENDAPATAN', $order->subtotal - $order->potongan_tukar_tambah,
                    'Pendapatan pesanan ' . $order->kode_order, $order->order_id);

                if ($order->total_deposit > 0) {
                    // sewa: biaya sewa dilepas, deposit tetap ditahan sampai barang dikembalikan
                    Escrow::where('order_id', $orderId)->update(['jumlah_ditahan' => 0]);
                    $this->ubahStatus($order, 'BERJALAN');

                    foreach ($order->items()->where('tipe_layanan', 'SEWA')->get() as $item) {
                        RentalReturn::create(['order_item_id' => $item->order_item_id, 'listing_id' => $item->listing_id, 'jatuh_tempo' => $item->tgl_sewa_selesai]);

                        $listing = Listing::lockForUpdate()->find($item->listing_id);
                        $sedangDisewa = (int) OrderItem::where('listing_id', $item->listing_id)->whereHas('order', fn ($q) => $q->where('status', 'BERJALAN'))->sum('jumlah');
                        if ($listing->status === 'AKTIF' && $listing->stok <= $sedangDisewa) {
                            $listing->update(['status' => 'DISEWA']);
                        }
                    }
                } else {
                    Escrow::where('order_id', $orderId)->update(['status' => 'DILEPAS_KE_PENJUAL', 'dilepas_at' => now()]);
                    $this->ubahStatus($order, 'SELESAI');
                }
            } else {
                Escrow::where('order_id', $orderId)->update(['status' => 'SENGKETA']);
                $this->ubahStatus($order, 'SENGKETA', ['catatan' => mb_substr((string) $catatan, 0, 255)]);

                SupportTicket::create([
                    'kategori' => 'BARANG_TIDAK_SESUAI', 'user_id' => $pembeli->user_id, 'order_id' => $order->order_id,
                    'subjek' => 'Barang tidak lolos pengecekan - ' . $order->kode_order,
                    'deskripsi' => $catatan ?: 'Pembeli menandai barang tidak lolos pengecekan di SafeZone.', 'prioritas' => 'TINGGI',
                ]);
            }

            return $order;
        });
    }

    // ------------------------------------------------------------------ pengembalian sewa (T5)

    /**
     * TRANSAKSI T5 - Pengembalian barang sewa oleh penjual.
     * Menghitung denda keterlambatan dan potongan kondisi dari deposit; sisa deposit kembali ke penyewa,
     * potongan menjadi pendapatan penjual, listing kembali AKTIF, order SELESAI.
     */
    public function kembalikanSewa(User $penjual, int $orderId, string $kondisi, ?string $catatan): Order
    {
        $persen = ['BAIK' => 0, 'RUSAK_RINGAN' => 0.25, 'RUSAK_BERAT' => 0.7, 'HILANG' => 1];
        if (!isset($persen[$kondisi])) {
            throw new BisnisException('Kondisi barang kembali tidak valid');
        }

        return DB::transaction(function () use ($penjual, $orderId, $kondisi, $catatan, $persen) {
            $order = Order::where('order_id', $orderId)->where('seller_id', $penjual->user_id)->lockForUpdate()->first();
            if (!$order) {
                throw new BisnisException('Pesanan tidak ditemukan');
            }
            if ($order->status !== 'BERJALAN') {
                throw new BisnisException('Pesanan ini tidak sedang dalam masa sewa');
            }

            $totalPotong = $totalKembali = 0.0;
            $returns = RentalReturn::with('orderItem')->whereHas('orderItem', fn ($q) => $q->where('order_id', $orderId))
                ->whereIn('status', ['BERJALAN', 'TERLAMBAT'])->get();

            foreach ($returns as $rr) {
                $item = $rr->orderItem;
                $telat = max((int) Carbon::parse($rr->jatuh_tempo)->startOfDay()->diffInDays(today(), false), 0);
                $denda = Hitung::denda($item, today());
                $potong = min($item->deposit, $denda + $item->deposit * $persen[$kondisi]);

                $rr->update([
                    'dikembalikan_at' => now(), 'hari_terlambat' => $telat, 'denda' => $potong, 'kondisi_kembali' => $kondisi,
                    'deposit_dikembalikan' => $item->deposit - $potong, 'catatan' => $catatan, 'dikonfirmasi_oleh' => $penjual->user_id,
                    'status' => ($kondisi === 'BAIK' && $telat === 0) ? 'SELESAI' : 'BERMASALAH',
                ]);

                $totalPotong += $potong;
                $totalKembali += $item->deposit - $potong;
            }

            if ($totalKembali > 0) {
                $this->dompet->kredit($order->buyer_id, 'REFUND', $totalKembali, 'Pengembalian deposit sewa ' . $order->kode_order, $order->order_id);
            }
            if ($totalPotong > 0) {
                $this->dompet->kredit($penjual->user_id, 'DENDA', $totalPotong, 'Denda / ganti rugi sewa ' . $order->kode_order, $order->order_id);
            }

            Escrow::where('order_id', $orderId)->update([
                'status' => $totalPotong > 0 ? 'DILEPAS_KE_PENJUAL' : 'DIKEMBALIKAN_KE_PEMBELI', 'dilepas_at' => now(),
            ]);
            Listing::whereIn('listing_id', $order->items()->pluck('listing_id'))->where('status', 'DISEWA')->update(['status' => 'AKTIF']);
            $this->ubahStatus($order, 'SELESAI');

            return $order;
        });
    }

    // ------------------------------------------------------------------ ulasan

    public function beriUlasan(User $user, int $orderId, int $rating, ?string $komentar): Review
    {
        if ($rating < 1 || $rating > 5) {
            throw new BisnisException('Rating harus antara 1 sampai 5 bintang');
        }

        return DB::transaction(function () use ($user, $orderId, $rating, $komentar) {
            $order = Order::find($orderId);
            if (!$order || !in_array((int) $user->user_id, [(int) $order->buyer_id, (int) $order->seller_id], true)) {
                throw new BisnisException('Pesanan tidak ditemukan');
            }
            if ($order->status !== 'SELESAI') {
                throw new BisnisException('Ulasan hanya dapat diberikan setelah transaksi selesai');
            }
            if (Review::where('order_id', $orderId)->where('reviewer_id', $user->user_id)->exists()) {
                throw new BisnisException('Anda sudah memberi ulasan untuk transaksi ini');
            }

            $dinilai = (int) $user->user_id === (int) $order->buyer_id ? $order->seller_id : $order->buyer_id;
            $review = Review::create(['order_id' => $orderId, 'reviewer_id' => $user->user_id, 'reviewee_id' => $dinilai, 'rating' => $rating, 'komentar' => $komentar]);

            // hitung ulang rating rata-rata pihak yang dinilai
            User::where('user_id', $dinilai)->update([
                'rating_rata' => round((float) Review::where('reviewee_id', $dinilai)->avg('rating'), 2),
                'jumlah_ulasan' => Review::where('reviewee_id', $dinilai)->count(),
            ]);
            Notifikasi::kirim($dinilai, 'Ulasan baru', "Anda menerima ulasan {$rating} bintang.", 'TRANSAKSI', $orderId);

            return $review;
        });
    }

    // ------------------------------------------------------------------ internal

    /** Mengubah status order + efek sampingnya (kembalikan stok/voucher bila batal, kirim notifikasi). */
    private function ubahStatus(Order $order, string $status, array $extra = []): void
    {
        $lama = $order->status;
        $order->update(['status' => $status] + $extra);

        if ($status === 'DIBATALKAN' && $lama !== 'DIBATALKAN') {
            foreach ($order->items()->where('tipe_layanan', '<>', 'SEWA')->get() as $item) {
                $l = Listing::lockForUpdate()->find($item->listing_id);
                $l->stok += $item->jumlah;
                if ($l->status === 'TERJUAL') {
                    $l->status = 'AKTIF';
                }
                $l->save();
            }
            if ($order->voucher_id) {
                VoucherUsage::where('order_id', $order->order_id)->delete();
                Voucher::where('voucher_id', $order->voucher_id)->where('terpakai', '>', 0)->decrement('terpakai');
            }
        }

        if ($status === $lama) {
            return;
        }

        $judul = 'Pesanan ' . $order->kode_order;
        Notifikasi::kirim($order->buyer_id, $judul, match ($status) {
            'DIBAYAR' => 'Pembayaran diterima. Dana ditahan aman di SirkulaPay Escrow.',
            'MENUNGGU_SERAH_TERIMA' => 'Penjual menerima pesanan. Cek jadwal & lokasi SafeZone serah terima.',
            'DIPERIKSA' => 'Serah terima dikonfirmasi. Periksa barang lalu beri keputusan lolos / tidak.',
            'BERJALAN' => 'Masa sewa dimulai. Kembalikan barang sebelum jatuh tempo.',
            'SELESAI' => 'Transaksi selesai. Jangan lupa beri ulasan.',
            'DIBATALKAN' => 'Pesanan dibatalkan. Dana (bila sudah dibayar) dikembalikan ke saldo SirkulaPay.',
            'SENGKETA' => 'Barang ditandai tidak lolos. Tim CS Sirkula akan membantu.',
            default => 'Status pesanan diperbarui.',
        }, 'TRANSAKSI', $order->order_id);

        if (in_array($status, ['DIBAYAR', 'DIBATALKAN', 'DIPERIKSA', 'SELESAI', 'SENGKETA'], true)) {
            Notifikasi::kirim($order->seller_id, $judul, match ($status) {
                'DIBAYAR' => 'Pesanan baru sudah dibayar. Terima atau tolak permintaan ini.',
                'DIBATALKAN' => 'Pesanan dibatalkan.',
                'DIPERIKSA' => 'Pembeli sedang memeriksa barang.',
                'SELESAI' => 'Transaksi selesai. Dana masuk ke saldo SirkulaPay Anda.',
                default => 'Pembeli menandai barang tidak lolos. Tim CS Sirkula akan menghubungi Anda.',
            }, 'TRANSAKSI', $order->order_id);
        }
    }
}

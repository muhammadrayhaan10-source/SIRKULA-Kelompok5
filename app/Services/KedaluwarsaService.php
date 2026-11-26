<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Order;
use App\Models\Payment;
use App\Models\RentalReturn;
use App\Models\TradeInOffer;

/** Pekerjaan berkala (php artisan sirkula:tutup-kedaluwarsa): tagihan, penawaran, dan sewa terlambat. */
class KedaluwarsaService
{
    public function __construct(private PesananService $pesanan)
    {
    }

    public function jalankan(): array
    {
        $hasil = ['tagihan' => 0, 'order' => 0, 'penawaran' => 0, 'terlambat' => 0];

        $hasil['tagihan'] = Payment::where('status', 'PENDING')->where('kedaluwarsa_at', '<', now())->update(['status' => 'KEDALUWARSA']);

        $orders = Order::where('status', 'MENUNGGU_PEMBAYARAN')->where('created_at', '<', now()->subDay())
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', 'PENDING')->where('kedaluwarsa_at', '>=', now()))->get();
        foreach ($orders as $o) {
            $this->pesanan->refund($o, 'Pembayaran tidak dilakukan tepat waktu');
            $hasil['order']++;
        }

        $hasil['penawaran'] = TradeInOffer::where('status', 'MENUNGGU')->where('created_at', '<', now()->subDays(3))->update(['status' => 'KEDALUWARSA']);

        $terlambat = RentalReturn::with('orderItem.order')->whereIn('status', ['BERJALAN', 'TERLAMBAT'])->whereDate('jatuh_tempo', '<', today())->get();
        foreach ($terlambat as $rr) {
            if ($rr->status === 'BERJALAN') {
                $o = $rr->orderItem->order;
                Notifikasi::kirim($o->buyer_id, 'Sewa melewati jatuh tempo', "Barang pesanan {$o->kode_order} belum dikembalikan. Denda berjalan setiap hari.", 'TRANSAKSI', $o->order_id);
            }
            $rr->update(['status' => 'TERLAMBAT', 'hari_terlambat' => (int) \Carbon\Carbon::parse($rr->jatuh_tempo)->startOfDay()->diffInDays(today())]);
            $hasil['terlambat']++;
        }

        return $hasil;
    }
}

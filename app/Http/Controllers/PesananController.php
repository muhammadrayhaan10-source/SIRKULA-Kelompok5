<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Safezone;
use App\Services\PesananService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PesananController extends Controller
{
    public function __construct(private PesananService $svc)
    {
    }

    /** Riwayat transaksi (tab Pembelian Saya / Penjualan Saya). */
    public function index(Request $request)
    {
        $uid = $request->user()->user_id;
        $peran = $request->query('peran') === 'jual' ? 'jual' : 'beli';
        $tipe = $request->query('tipe');
        $status = $request->query('status');

        $pesanan = Order::ringkas()
            ->where($peran === 'jual' ? 'seller_id' : 'buyer_id', $uid)
            ->when(in_array($tipe, ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA'], true), fn ($w) => $w->whereHas('items', fn ($i) => $i->where('tipe_layanan', $tipe)))
            ->when($status, fn ($w) => $w->where('status', $status))
            ->orderByDesc('order_id')
            ->paginate(10)
            ->withQueryString();

        $saldo = $request->user()->saldo;
        $totalJual = (float) DB::table('wallet_transactions as wt')->join('wallets as w', 'w.wallet_id', '=', 'wt.wallet_id')
            ->where('w.user_id', $uid)->where('wt.tipe', 'PENDAPATAN')->sum('wt.jumlah');

        return view('pesanan.index', compact('pesanan', 'peran', 'tipe', 'status', 'saldo', 'totalJual'));
    }

    public function show(Request $request, int $id)
    {
        $uid = (int) $request->user()->user_id;
        $order = Order::with(['items.listing', 'items.offer', 'items.rentalReturn', 'payments', 'escrow', 'handover.safezone', 'safezone', 'buyer', 'seller', 'reviews'])->findOrFail($id);

        abort_unless(in_array($uid, [(int) $order->buyer_id, (int) $order->seller_id], true), 403, 'Anda tidak terlibat dalam pesanan ini.');

        $sebagai = $uid === (int) $order->buyer_id ? 'pembeli' : 'penjual';
        $safezones = Safezone::where('is_verified', true)->orderBy('nama_lokasi')->get();
        $sudahUlas = $order->reviews->contains(fn ($r) => (int) $r->reviewer_id === $uid);
        $tipe = $order->items->first()?->tipe_layanan;

        return view('pesanan.show', compact('order', 'sebagai', 'safezones', 'sudahUlas', 'tipe'));
    }

    /** Halaman pembayaran: pilih metode atau tampilkan VA / QRIS aktif. */
    public function bayar(Request $request, int $id)
    {
        $order = Order::with('items.listing')->where('buyer_id', $request->user()->user_id)->findOrFail($id);

        $aktif = Payment::where('order_id', $id)->where('status', 'PENDING')
            ->where('kedaluwarsa_at', '>=', now())->orderByDesc('payment_id')->first();

        return view('pesanan.bayar', compact('order', 'aktif'));
    }

    public function buatPembayaran(Request $request, int $id)
    {
        $data = $request->validate([
            'metode' => 'required|in:VIRTUAL_ACCOUNT,QRIS',
            'bank' => 'nullable|required_if:metode,VIRTUAL_ACCOUNT|in:BCA,BNI,MANDIRI,PERMATA,BRI',
        ]);

        return $this->aksi(fn () => $this->svc->buatPembayaran($request->user(), $id, $data['metode'], $data['bank'] ?? null),
            'Tagihan pembayaran dibuat.', route('pesanan.bayar', $id));
    }

    /** Simulasi notifikasi bank/QRIS (pengganti webhook payment gateway di lingkungan demo). */
    public function simulasi(Request $request, int $id)
    {
        $pay = Payment::whereHas('order', fn ($q) => $q->where('buyer_id', $request->user()->user_id))->findOrFail($id);

        return $this->aksi(fn () => $this->svc->konfirmasiPembayaran($pay->payment_id),
            'Pembayaran diterima. Dana ditahan aman di SirkulaPay Escrow.', route('pesanan.show', $pay->order_id));
    }

    public function batal(Request $request, int $id)
    {
        return $this->aksi(fn () => $this->svc->batalkan($request->user(), $id),
            'Pesanan dibatalkan. Dana (jika sudah dibayar) dikembalikan ke saldo SirkulaPay.', route('pesanan.show', $id));
    }

    /** Penjual menerima (atur SafeZone & jadwal) atau menolak pesanan. */
    public function respon(Request $request, int $id)
    {
        $data = $request->validate([
            'terima' => 'required|in:0,1',
            'safezone_id' => 'nullable|required_if:terima,1|integer',
            'jadwal' => 'nullable|required_if:terima,1|date',
            'alasan' => 'nullable|string|max:200',
        ]);
        $jadwal = !empty($data['jadwal']) ? date('Y-m-d H:i:s', strtotime($data['jadwal'])) : null;

        return $this->aksi(fn () => $this->svc->respon($request->user(), $id, (bool) $data['terima'], $data['safezone_id'] ?? null, $jadwal, $data['alasan'] ?? null),
            $data['terima'] ? 'Pesanan diterima. Jadwal serah terima di SafeZone telah ditetapkan.' : 'Pesanan ditolak, dana dikembalikan ke pembeli.',
            route('pesanan.show', $id));
    }

    public function serahTerima(Request $request, int $id)
    {
        return $this->aksi(fn () => $this->svc->konfirmasiSerahTerima($request->user(), $id), 'Kehadiran / serah terima Anda dikonfirmasi.');
    }

    /** TRANSAKSI T3: pembeli memutuskan barang lolos / tidak lolos pengecekan. */
    public function cek(Request $request, int $id)
    {
        $data = $request->validate([
            'hasil' => 'required|in:LOLOS,TIDAK_LOLOS',
            'catatan' => 'nullable|required_if:hasil,TIDAK_LOLOS|string|max:255',
        ]);

        return $this->aksi(fn () => $this->svc->hasilPengecekan($request->user(), $id, $data['hasil'], $data['catatan'] ?? null),
            $data['hasil'] === 'LOLOS' ? 'Barang dinyatakan lolos. Dana dilepas ke penjual.' : 'Barang ditandai tidak lolos. Tiket bantuan otomatis dibuat untuk CS Sirkula.');
    }

    /** TRANSAKSI T5: penjual mengonfirmasi barang sewa sudah kembali. */
    public function kembali(Request $request, int $id)
    {
        $data = $request->validate(['kondisi' => 'required|in:BAIK,RUSAK_RINGAN,RUSAK_BERAT,HILANG', 'catatan' => 'nullable|string|max:255']);

        return $this->aksi(fn () => $this->svc->kembalikanSewa($request->user(), $id, $data['kondisi'], $data['catatan'] ?? null),
            'Pengembalian dikonfirmasi. Deposit diproses sesuai kondisi & keterlambatan.');
    }

    public function ulasan(Request $request, int $id)
    {
        $data = $request->validate(['rating' => 'required|integer|min:1|max:5', 'komentar' => 'nullable|string|max:500']);

        return $this->aksi(fn () => $this->svc->beriUlasan($request->user(), $id, (int) $data['rating'], $data['komentar'] ?? null), 'Terima kasih atas ulasan Anda.');
    }
}

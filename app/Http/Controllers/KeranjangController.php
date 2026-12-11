<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Listing;
use App\Models\Safezone;
use App\Models\Voucher;
use App\Services\CheckoutService;
use App\Services\KeranjangService;
use App\Support\Hitung;
use Illuminate\Http\Request;

class KeranjangController extends Controller
{
    public function __construct(private KeranjangService $keranjang, private CheckoutService $checkout)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $tab = in_array($request->query('tab'), ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA'], true) ? $request->query('tab') : 'PRELOVED';
        $kode = strtoupper(trim((string) $request->query('voucher', '')));

        $semua = CartItem::with(['listing.seller', 'listing.images', 'offer'])->where('cart_id', $user->cart->cart_id)->orderBy('cart_item_id')->get();
        $semua = $semua->sortBy(fn ($i) => $i->listing->seller_id)->values();
        $jumlahPerTab = $semua->groupBy('tipe_layanan')->map->count();
        $item = $semua->where('tipe_layanan', $tab)->values();

        // Pratinjau biaya per penjual (rumus sama dengan CheckoutService); voucher hanya untuk order pertama
        $ringkas = [];
        $voucherDipakai = false;
        $voucher = $kode !== '' ? Voucher::where('kode', $kode)->first() : null;
        foreach ($item->groupBy('seller_id') as $sellerId => $rows) {
            $subtotal = (float) $rows->sum('subtotal_item');
            $potongan = min((float) $rows->sum('estimasi_nilai'), $subtotal);
            $deposit = (float) $rows->sum('deposit_item');
            $diskon = 0.0;
            if ($voucher && !$voucherDipakai) {
                $diskon = Hitung::diskonVoucher($voucher, $tab, $subtotal - $potongan);
                $voucherDipakai = $diskon > 0;
            }
            $biaya = Hitung::biayaLayanan($subtotal - $potongan);
            $ringkas[$sellerId] = [
                'penjual' => $rows->first()->nama_penjual, 'subtotal' => $subtotal, 'potongan' => $potongan, 'deposit' => $deposit,
                'diskon' => $diskon, 'biaya' => $biaya, 'total' => $subtotal - $potongan - $diskon + $biaya + $deposit,
            ];
        }
        $totalBayar = collect($ringkas)->sum('total');
        $voucherPesan = $kode === '' ? null : ($voucher ? ($voucherDipakai ? 'Voucher berhasil dipasang.' : 'Voucher tidak berlaku untuk keranjang ini.') : 'Kode voucher tidak ditemukan.');

        $voucherTersedia = Voucher::where('is_aktif', true)->where('akhir_berlaku', '>=', now())->whereColumn('terpakai', '<', 'kuota')
            ->whereIn('berlaku_untuk', ['SEMUA', $tab])->get();
        $safezones = Safezone::where('is_verified', true)->orderBy('nama_lokasi')->get();

        return view('keranjang.index', compact('tab', 'item', 'jumlahPerTab', 'ringkas', 'totalBayar', 'kode', 'voucherPesan', 'voucherTersedia', 'safezones'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'listing_id' => 'required|integer|exists:listings,listing_id',
            'jumlah' => 'nullable|integer|min:1|max:99',
            'tgl_sewa_mulai' => 'nullable|date',
            'tgl_sewa_selesai' => 'nullable|date|after_or_equal:tgl_sewa_mulai',
            'offer_id' => 'nullable|integer',
        ]);
        $listing = Listing::findOrFail($data['listing_id']);

        return $this->aksi(fn () => $this->keranjang->tambah($request->user(), $listing, $data), 'Ditambahkan ke keranjang.',
            route('keranjang.index', ['tab' => $listing->tipe_layanan]));
    }

    public function destroy(Request $request, int $id)
    {
        CartItem::where('cart_item_id', $id)->where('cart_id', $request->user()->cart->cart_id)->delete();

        return back()->with('success', 'Barang dihapus dari keranjang.');
    }

    /** TRANSAKSI T1: checkout item terpilih di keranjang -> satu order (header) per penjual dengan banyak item (detail). */
    public function checkout(Request $request)
    {
        $data = $request->validate([
            'tipe' => 'required|in:PRELOVED,TUKAR_TAMBAH,SEWA',
            'voucher' => 'nullable|string|max:30',
            'safezone_id' => 'nullable|integer',
            'selected_items' => 'required|array|min:1',
            'selected_items.*' => 'integer',
        ], [
            'selected_items.required' => 'Pilih minimal satu barang dengan mencentangnya terlebih dahulu.',
            'selected_items.min' => 'Pilih minimal satu barang dengan mencentangnya terlebih dahulu.',
        ]);

        $orders = collect();
        $res = $this->aksi(function () use ($request, $data, &$orders) {
            $orders = $this->checkout->checkout(
                $request->user(),
                $data['tipe'],
                $data['voucher'] ?? null,
                $data['safezone_id'] ?? null,
                $data['selected_items']
            );
        }, 'Pesanan dibuat. Silakan selesaikan pembayaran.');

        if ($orders->isEmpty()) {
            return $res;
        }

        return redirect()->route('pesanan.bayar', $orders->first()->order_id)->with('success', $orders->count() > 1
            ? 'Pesanan dibuat (' . $orders->count() . ' penjual). Bayar pesanan pertama sekarang; sisanya ada di Riwayat Transaksi.'
            : 'Pesanan dibuat. Silakan pilih metode pembayaran.');
    }

    /** Direct checkout langsung dari halaman detail produk untuk semua layanan. */
    public function checkoutLangsung(Request $request, int $id)
    {
        $data = $request->validate([
            'jumlah' => 'nullable|integer|min:1|max:99',
            'tgl_sewa_mulai' => 'nullable|date',
            'tgl_sewa_selesai' => 'nullable|date|after_or_equal:tgl_sewa_mulai',
            'offer_id' => 'nullable|integer',
            'voucher' => 'nullable|string|max:30',
            'safezone_id' => 'nullable|integer',
        ]);

        $listing = Listing::findOrFail($id);
        $order = null;

        $res = $this->aksi(function () use ($request, $listing, $data, &$order) {
            $order = $this->checkout->checkoutLangsung($request->user(), $listing, $data);
        }, 'Pesanan dibuat. Silakan pilih metode pembayaran.');

        if (!$order) {
            return $res;
        }

        return redirect()->route('pesanan.bayar', $order->order_id)
            ->with('success', 'Pesanan dibuat. Silakan pilih metode pembayaran.');
    }
}

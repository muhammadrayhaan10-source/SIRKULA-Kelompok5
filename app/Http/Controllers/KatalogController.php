<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Models\Review;
use App\Models\TradeInOffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Halaman publik (Guest boleh membaca): katalog dan detail barang. */
class KatalogController extends Controller
{
    public function index(Request $request)
    {
        $tipe = in_array($request->query('tipe'), ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA'], true) ? $request->query('tipe') : null;
        $q = trim((string) $request->query('q', ''));
        $kategori = $request->query('kategori');
        $urut = $request->query('urut', 'terbaru');

        $listing = Listing::katalog()
            ->where('status', 'AKTIF')
            ->when($tipe, fn ($w) => $w->where('tipe_layanan', $tipe))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('judul', 'ilike', "%{$q}%")->orWhere('merek', 'ilike', "%{$q}%")))
            ->when($kategori, fn ($w) => $w->whereHas('category', fn ($c) => $c->where('slug', $kategori)))
            ->when($urut === 'termurah', fn ($w) => $w->orderByRaw("CASE WHEN tipe_layanan = 'SEWA' THEN harga_sewa_per_hari ELSE harga END ASC"))
            ->when($urut === 'termahal', fn ($w) => $w->orderByRaw("CASE WHEN tipe_layanan = 'SEWA' THEN harga_sewa_per_hari ELSE harga END DESC"))
            ->when($urut === 'populer', fn ($w) => $w->orderByDesc('jumlah_dilihat'))
            ->when(!in_array($urut, ['termurah', 'termahal', 'populer'], true), fn ($w) => $w->orderByDesc('listing_id'))
            ->paginate(12)
            ->withQueryString();

        $kategoriList = Category::orderBy('nama_kategori')->get();

        return view('katalog.index', compact('listing', 'tipe', 'q', 'kategori', 'urut', 'kategoriList'));
    }

    public function show(Request $request, int $id)
    {
        $listing = Listing::katalog()->findOrFail($id);
        $me = $request->user();   // null untuk Guest

        $boleh = in_array($listing->status, ['AKTIF', 'TERJUAL', 'DISEWA'], true)
            || ($me && ((int) $listing->seller_id === (int) $me->user_id || $me->isAdmin()));
        abort_unless($boleh, 404);

        $listing->increment('jumlah_dilihat');

        $gambar = $listing->images;
        $ulasan = Review::with('reviewer', 'order.items.listing')->where('reviewee_id', $listing->seller_id)->orderByDesc('review_id')->limit(5)->get();
        $tawaranSaya = $me ? TradeInOffer::where('listing_id', $id)->where('buyer_id', $me->user_id)->orderByDesc('offer_id')->get() : collect();

        // tanggal yang sudah terisi (sewa)
        $terisi = $listing->tipe_layanan === 'SEWA'
            ? DB::table('order_items as oi')->join('orders as o', 'o.order_id', '=', 'oi.order_id')
                ->where('oi.listing_id', $id)->whereNotIn('o.status', ['DIBATALKAN', 'SELESAI'])
                ->whereDate('oi.tgl_sewa_selesai', '>=', now()->toDateString())
                ->orderBy('oi.tgl_sewa_mulai')->get(['oi.tgl_sewa_mulai', 'oi.tgl_sewa_selesai', 'oi.jumlah'])
            : collect();

        $milikSendiri = $me && (int) $listing->seller_id === (int) $me->user_id;

        return view('katalog.show', compact('listing', 'gambar', 'ulasan', 'tawaranSaya', 'terisi', 'milikSendiri'));
    }
}

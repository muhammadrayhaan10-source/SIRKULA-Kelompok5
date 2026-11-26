<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListingRequest;
use App\Models\Category;
use App\Models\Listing;
use App\Models\ListingImage;
use App\Models\Order;
use App\Models\Safezone;
use App\Models\TradeInOffer;
use App\Services\PengajuanListingService;
use Illuminate\Http\Request;

/**
 * DATA MASTER M3 - Barang (Listing). Resource controller untuk pemilik listing (Role 2 / USER).
 * Listing baru berstatus DRAFT, lalu diajukan ke admin (transaksi T2) sebelum tayang di katalog.
 */
class ListingController extends Controller
{
    public function __construct(private PengajuanListingService $pengajuan)
    {
    }

    /** index: dasbor penjual per layanan + permintaan masuk. */
    public function index(Request $request)
    {
        $uid = $request->user()->user_id;
        $tab = in_array($request->query('tab'), ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA'], true) ? $request->query('tab') : 'PRELOVED';
        $q = trim((string) $request->query('q', ''));

        $listing = Listing::katalog()->where('seller_id', $uid)->where('tipe_layanan', $tab)
            ->when($q !== '', fn ($w) => $w->where('judul', 'ilike', "%{$q}%"))
            ->orderByDesc('listing_id')->paginate(9)->withQueryString();

        $perTipe = fn ($query) => $query->whereHas('items', fn ($i) => $i->where('tipe_layanan', $tab));
        $permintaan = $perTipe(Order::ringkas()->where('seller_id', $uid)->where('status', 'DIBAYAR'))->orderBy('order_id')->get();
        $berjalan = $perTipe(Order::ringkas()->where('seller_id', $uid)->whereIn('status', ['MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN']))->orderBy('order_id')->get();
        $tawaran = $tab === 'SEWA' ? collect()
            : TradeInOffer::with(['listing.images', 'listing.seller', 'buyer'])->where('status', 'MENUNGGU')
                ->whereHas('listing', fn ($l) => $l->where('seller_id', $uid))->orderBy('offer_id')->get();

        $ringkas = [
            'aktif' => Listing::where('seller_id', $uid)->where('tipe_layanan', $tab)->where('status', 'AKTIF')->count(),
            'selesai' => Order::where('seller_id', $uid)->where('status', 'SELESAI')->whereHas('items', fn ($i) => $i->where('tipe_layanan', $tab))->count(),
        ];

        return view('listing.index', compact('tab', 'listing', 'permintaan', 'berjalan', 'tawaran', 'ringkas', 'q'));
    }

    public function create(Request $request)
    {
        $tipe = in_array($request->query('tipe'), ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA'], true) ? $request->query('tipe') : 'PRELOVED';

        return view('listing.form', [
            'listing' => new Listing(['tipe_layanan' => $tipe, 'kondisi' => 'BAIK', 'stok' => 1]),
            'gambar' => collect(), 'spesifikasiTeks' => '',
        ] + $this->opsiForm());
    }

    public function store(ListingRequest $request)
    {
        $v = $request->validated();
        $data = $this->olahData($request, $v['tipe_layanan']);
        $data['seller_id'] = $request->user()->user_id;
        $data['status'] = 'DRAFT';

        $listing = null;
        $res = $this->aksi(function () use ($data, $request, $v, &$listing) {
            $listing = Listing::create($data);
            $this->simpanFoto($request, $listing);
            if ($v['aksi_simpan'] === 'AJUKAN') {
                $this->pengajuan->ajukan($request->user(), $listing->listing_id);
            }
        }, 'Listing disimpan.');

        if (!$listing || !$listing->exists) {
            return $res;
        }

        return redirect()->route('listing.index', ['tab' => $data['tipe_layanan']])
            ->with('success', $v['aksi_simpan'] === 'AJUKAN' ? 'Listing disimpan dan diajukan ke admin untuk ditinjau.' : 'Listing disimpan sebagai draft.');
    }

    /** show: halaman detail memakai halaman katalog publik. */
    public function show(int $id)
    {
        return redirect()->route('katalog.show', $id);
    }

    public function edit(Request $request, int $id)
    {
        $listing = Listing::where('seller_id', $request->user()->user_id)->findOrFail($id);
        $gambar = $listing->images;
        $spesifikasiTeks = collect($listing->spesifikasi ?? [])->map(fn ($v, $k) => "$k: $v")->implode("\n");

        return view('listing.form', compact('listing', 'gambar', 'spesifikasiTeks') + $this->opsiForm());
    }

    public function update(ListingRequest $request, int $id)
    {
        $listing = Listing::where('seller_id', $request->user()->user_id)->findOrFail($id);
        $v = $request->validated();

        $data = $this->olahData($request, $listing->tipe_layanan);   // jenis layanan tidak dapat diubah
        unset($data['tipe_layanan']);

        return $this->aksi(function () use ($listing, $data, $request, $v) {
            $listing->update($data);
            $this->simpanFoto($request, $listing);
            if ($v['aksi_simpan'] === 'AJUKAN' && in_array($listing->status, ['DRAFT', 'DITOLAK', 'NONAKTIF'], true)) {
                $this->pengajuan->ajukan($request->user(), $listing->listing_id);
            }
        }, 'Listing diperbarui.', route('listing.index', ['tab' => $listing->tipe_layanan]));
    }

    /** Mengajukan listing DRAFT / DITOLAK ke admin (transaksi T2). */
    public function ajukan(Request $request, int $id)
    {
        return $this->aksi(fn () => $this->pengajuan->ajukan($request->user(), $id), 'Listing diajukan ke admin untuk ditinjau.');
    }

    /** Mengaktifkan / menonaktifkan listing yang sudah pernah disetujui. */
    public function status(Request $request, int $id)
    {
        $listing = Listing::where('seller_id', $request->user()->user_id)->findOrFail($id);

        if (!in_array($listing->status, ['AKTIF', 'NONAKTIF'], true)) {
            return back()->with('error', 'Status listing ini tidak dapat diubah.');
        }
        if ($listing->status === 'NONAKTIF' && !$listing->pengajuan()->where('status', 'DISETUJUI')->exists()) {
            return back()->with('error', 'Listing belum pernah disetujui admin. Ajukan terlebih dahulu.');
        }

        $listing->update(['status' => $listing->status === 'AKTIF' ? 'NONAKTIF' : 'AKTIF']);

        return back()->with('success', 'Status listing diperbarui.');
    }

    public function destroy(Request $request, int $id)
    {
        $listing = Listing::where('seller_id', $request->user()->user_id)->findOrFail($id);

        if ($listing->orderItems()->exists()) {
            return back()->with('error', 'Listing "' . $listing->judul . '" sudah punya riwayat transaksi sehingga tidak dapat dihapus. Nonaktifkan saja.');
        }
        if (in_array($listing->status, ['DIAJUKAN'], true)) {
            return back()->with('error', 'Listing sedang diajukan ke admin dan tidak dapat dihapus.');
        }

        $listing->delete();

        return back()->with('success', 'Listing dihapus.');
    }

    // ---------------------------------------------------------------------------------

    private function opsiForm(): array
    {
        return [
            'kategori' => Category::orderBy('nama_kategori')->get(),
            'safezones' => Safezone::where('is_verified', true)->orderBy('nama_lokasi')->get(),
        ];
    }

    private function olahData(Request $request, string $tipe): array
    {
        $v = $request->only(['judul', 'category_id', 'deskripsi', 'kondisi', 'merek', 'safezone_id', 'stok', 'harga', 'harga_sewa_per_hari', 'deposit_sewa', 'min_durasi_hari', 'max_durasi_hari']);
        $v['tipe_layanan'] = $tipe;

        $spek = [];
        foreach (preg_split('/\r?\n/', (string) $request->input('spesifikasi_teks', '')) as $baris) {
            if (str_contains($baris, ':')) {
                [$k, $val] = array_map('trim', explode(':', $baris, 2));
                if ($k !== '' && $val !== '') {
                    $spek[$k] = $val;
                }
            }
        }
        $v['spesifikasi'] = $spek ?: null;
        $v['terima_tukar_tambah'] = $tipe === 'TUKAR_TAMBAH' || ($tipe === 'PRELOVED' && $request->boolean('terima_tukar_tambah'));
        $v['safezone_id'] = $v['safezone_id'] ?? null ?: null;

        if ($tipe === 'SEWA') {
            $v['harga'] = 0;
        } else {
            $v['harga_sewa_per_hari'] = $v['deposit_sewa'] = $v['min_durasi_hari'] = $v['max_durasi_hari'] = null;
        }

        return $v;
    }

    private function simpanFoto(Request $request, Listing $listing): void
    {
        $ada = ListingImage::where('listing_id', $listing->listing_id)->count();
        foreach ($request->file('foto', []) as $i => $file) {
            $nama = 'listing-' . $listing->listing_id . '-' . time() . "-$i." . $file->extension();
            $file->move(public_path('uploads/listing'), $nama);
            ListingImage::create([
                'listing_id' => $listing->listing_id, 'url_gambar' => 'uploads/listing/' . $nama,
                'is_utama' => $ada === 0 && $i === 0, 'urutan' => $ada + $i,
            ]);
        }
    }
}

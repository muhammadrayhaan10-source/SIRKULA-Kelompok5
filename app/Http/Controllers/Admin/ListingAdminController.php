<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use Illuminate\Http\Request;

/** Admin terhadap data master Barang: baca, ubah status (moderasi), dan hapus (bila belum bertransaksi). */
class ListingAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));

        $listing = Listing::katalog()
            ->when($status, fn ($w) => $w->where('status', $status))
            ->when($q !== '', fn ($w) => $w->where('judul', 'ilike', "%{$q}%"))
            ->orderByDesc('listing_id')->paginate(12)->withQueryString();

        return view('admin.listing', compact('listing', 'status', 'q'));
    }

    public function status(Request $request, int $id)
    {
        $data = $request->validate(['status' => 'required|in:AKTIF,DITOLAK,NONAKTIF']);
        $listing = Listing::findOrFail($id);

        if (in_array($listing->status, ['TERJUAL', 'DISEWA'], true)) {
            return back()->with('error', 'Listing sedang dalam transaksi dan tidak dapat diubah.');
        }
        $listing->update($data);

        return back()->with('success', 'Status listing diperbarui.');
    }

    public function destroy(int $id)
    {
        $listing = Listing::findOrFail($id);

        if ($listing->orderItems()->exists()) {
            return back()->with('error', 'Listing sudah punya riwayat transaksi sehingga tidak dapat dihapus. Nonaktifkan saja.');
        }
        $listing->delete();

        return back()->with('success', 'Listing dihapus.');
    }
}

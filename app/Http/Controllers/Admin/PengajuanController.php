<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanListing;
use App\Services\PengajuanListingService;
use Illuminate\Http\Request;

/** TRANSAKSI T2 (sisi Role 1 / ADMIN): meninjau pengajuan listing dari pengguna. */
class PengajuanController extends Controller
{
    public function __construct(private PengajuanListingService $svc)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'MENUNGGU');
        $pengajuan = PengajuanListing::with(['listing.category', 'listing.images', 'pengaju', 'peninjau'])
            ->when($status !== 'SEMUA', fn ($w) => $w->where('status', $status))
            ->orderByDesc('pengajuan_id')->paginate(10)->withQueryString();

        return view('admin.pengajuan', compact('pengajuan', 'status'));
    }

    public function tinjau(Request $request, int $id)
    {
        $data = $request->validate(['keputusan' => 'required|in:SETUJU,TOLAK', 'catatan_admin' => 'nullable|string|max:255']);

        return $this->aksi(fn () => $this->svc->tinjau($request->user(), $id, $data['keputusan'] === 'SETUJU', $data['catatan_admin'] ?? null),
            $data['keputusan'] === 'SETUJU' ? 'Pengajuan disetujui, listing tayang di katalog.' : 'Pengajuan ditolak.');
    }
}

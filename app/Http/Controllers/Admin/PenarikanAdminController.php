<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\DompetService;
use Illuminate\Http\Request;

/** Penarikan dana: diajukan pengguna (Role 2), diproses admin (Role 1). */
class PenarikanAdminController extends Controller
{
    public function __construct(private DompetService $dompet)
    {
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'DIPROSES');
        $penarikan = Withdrawal::with(['user', 'ewallet'])->when($status !== 'SEMUA', fn ($w) => $w->where('status', $status))
            ->orderByDesc('withdraw_id')->paginate(12)->withQueryString();

        return view('admin.penarikan', compact('penarikan', 'status'));
    }

    public function proses(Request $request, int $id)
    {
        $data = $request->validate(['aksi' => 'required|in:BERHASIL,GAGAL']);

        return $this->aksi(fn () => $this->dompet->prosesPenarikan($id, $data['aksi'], $request->user()),
            $data['aksi'] === 'BERHASIL' ? 'Penarikan ditandai berhasil.' : 'Penarikan ditandai gagal dan dana dikembalikan ke saldo pengguna.');
    }
}

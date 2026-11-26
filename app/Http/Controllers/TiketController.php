<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use Illuminate\Http\Request;

/** Tiket bantuan: pengguna melihat tiket miliknya; admin (pengelola) melihat dan menangani semua tiket. */
class TiketController extends Controller
{
    private function staf(Request $r): bool
    {
        return $r->user()->isAdmin();
    }

    public function index(Request $request)
    {
        $uid = $request->user()->user_id;
        $status = $request->query('status');

        $tiket = SupportTicket::with(['user', 'penangan', 'order'])->withCount('replies')
            ->when(!$this->staf($request), fn ($w) => $w->where('user_id', $uid))
            ->when($status, fn ($w) => $w->where('status', $status))
            ->orderByRaw("CASE status WHEN 'TERBUKA' THEN 1 WHEN 'DIPROSES' THEN 2 WHEN 'SELESAI' THEN 3 ELSE 4 END")
            ->orderByDesc('ticket_id')
            ->paginate(10)->withQueryString();

        $pesananSaya = Order::ringkas()->where(fn ($w) => $w->where('buyer_id', $uid)->orWhere('seller_id', $uid))
            ->orderByDesc('order_id')->limit(30)->get();

        return view('tiket.index', compact('tiket', 'status', 'pesananSaya') + ['staf' => $this->staf($request)]);
    }

    public function store(Request $request)
    {
        $uid = $request->user()->user_id;
        $data = $request->validate([
            'kategori' => 'required|in:KENDALA_ESCROW,KENDALA_PEMBAYARAN,BARANG_TIDAK_SESUAI,KETERLAMBATAN_SEWA,TUKAR_TAMBAH,AKUN,LAINNYA',
            'order_id' => 'nullable|integer',
            'subjek' => 'required|string|max:150',
            'deskripsi' => 'required|string|max:2000',
            'prioritas' => 'required|in:RENDAH,SEDANG,TINGGI',
        ]);

        if (!empty($data['order_id']) && !Order::where('order_id', $data['order_id'])->where(fn ($w) => $w->where('buyer_id', $uid)->orWhere('seller_id', $uid))->exists()) {
            return back()->withInput()->with('error', 'Pesanan yang dipilih bukan milik Anda.');
        }

        $tiket = SupportTicket::create($data + ['user_id' => $uid, 'nomor_tiket' => '']);

        return redirect()->route('tiket.show', $tiket->ticket_id)->with('success', 'Tiket dibuat. Tim CS Sirkula akan segera membalas.');
    }

    public function show(Request $request, int $id)
    {
        $tiket = SupportTicket::with(['user', 'penangan', 'order'])->findOrFail($id);
        abort_unless($this->staf($request) || (int) $tiket->user_id === (int) $request->user()->user_id, 403);
        $balasan = TicketReply::with('user.role')->where('ticket_id', $id)->orderBy('reply_id')->get();

        return view('tiket.show', compact('tiket', 'balasan') + ['staf' => $this->staf($request)]);
    }

    public function balas(Request $request, int $id)
    {
        $tiket = SupportTicket::findOrFail($id);
        abort_unless($this->staf($request) || (int) $tiket->user_id === (int) $request->user()->user_id, 403);
        $data = $request->validate(['isi' => 'required|string|max:2000']);

        if (in_array($tiket->status, ['SELESAI', 'DITUTUP'], true)) {
            return back()->with('error', 'Tiket sudah ditutup.');
        }

        TicketReply::create(['ticket_id' => $id, 'user_id' => $request->user()->user_id, 'isi' => $data['isi']]);

        return back()->with('success', 'Balasan terkirim.');
    }

    public function status(Request $request, int $id)
    {
        $tiket = SupportTicket::findOrFail($id);
        $data = $request->validate(['status' => 'required|in:DIPROSES,SELESAI,DITUTUP']);

        $boleh = $this->staf($request) || ((int) $tiket->user_id === (int) $request->user()->user_id && $data['status'] === 'DITUTUP');
        abort_unless($boleh, 403);

        $tiket->update([
            'status' => $data['status'],
            'closed_at' => in_array($data['status'], ['SELESAI', 'DITUTUP'], true) ? now() : null,
            'assigned_cs_id' => $tiket->assigned_cs_id ?? ($this->staf($request) ? $request->user()->user_id : null),
        ]);

        return back()->with('success', 'Status tiket diperbarui.');
    }
}

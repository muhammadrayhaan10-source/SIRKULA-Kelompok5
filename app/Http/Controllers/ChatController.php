<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\SupportTicket;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request)
    {
        $uid = (int) $request->user()->user_id;
        $percakapan = Conversation::with(['listing', 'buyer', 'seller', 'pesanTerakhir'])
            ->where(fn ($w) => $w->where('buyer_id', $uid)->orWhere('seller_id', $uid))
            ->orderByDesc('last_message_at')->get();
        $tiketAktif = SupportTicket::where('user_id', $uid)->whereIn('status', ['TERBUKA', 'DIPROSES'])->orderByDesc('ticket_id')->first();

        return view('chat.index', compact('percakapan', 'tiketAktif', 'uid'));
    }

    /** Membuka percakapan pembeli-penjual untuk sebuah barang (dibuat bila belum ada). */
    public function mulai(Request $request, int $listing)
    {
        $l = Listing::findOrFail($listing);
        if ((int) $l->seller_id === (int) $request->user()->user_id) {
            return back()->with('error', 'Anda tidak dapat chat dengan diri sendiri');
        }

        $conv = Conversation::firstOrCreate(
            ['listing_id' => $l->listing_id, 'buyer_id' => $request->user()->user_id, 'seller_id' => $l->seller_id],
            ['last_message_at' => now()]
        );

        return redirect()->route('chat.show', $conv->conversation_id);
    }

    public function show(Request $request, int $id)
    {
        $uid = (int) $request->user()->user_id;
        $conv = Conversation::with(['listing', 'buyer', 'seller'])->findOrFail($id);
        abort_unless(in_array($uid, [(int) $conv->buyer_id, (int) $conv->seller_id], true), 403);

        Message::where('conversation_id', $id)->where('sender_id', '!=', $uid)->where('is_dibaca', false)->update(['is_dibaca' => true]);
        $pesan = Message::with('sender')->where('conversation_id', $id)->orderBy('message_id')->get();
        $lawan = $uid === (int) $conv->buyer_id ? $conv->nama_penjual : $conv->nama_pembeli;

        return view('chat.show', compact('conv', 'pesan', 'lawan', 'uid'));
    }

    public function kirim(Request $request, int $id)
    {
        $uid = $request->user()->user_id;
        $data = $request->validate(['isi_pesan' => 'required|string|max:1000']);
        $conv = Conversation::where('conversation_id', $id)->where(fn ($w) => $w->where('buyer_id', $uid)->orWhere('seller_id', $uid))->firstOrFail();

        Message::create(['conversation_id' => $conv->conversation_id, 'sender_id' => $uid, 'isi_pesan' => $data['isi_pesan'], 'sent_at' => now()]);

        return redirect()->route('chat.show', $id);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $notif = Notifikasi::where('user_id', $request->user()->user_id)->orderByDesc('notif_id')->paginate(15);

        return view('notifikasi.index', compact('notif'));
    }

    public function baca(Request $request)
    {
        Notifikasi::where('user_id', $request->user()->user_id)->where('is_dibaca', 0)->update(['is_dibaca' => 1]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function saya(Request $request)
    {
        $user = $request->user();
        $profil = $user;
        $ringkas = [
            'listing' => DB::table('listings')->where('seller_id', $user->user_id)->where('status', 'AKTIF')->count(),
            'disewa' => DB::table('listings')->where('seller_id', $user->user_id)->where('status', 'DISEWA')->count(),
            'tukar' => DB::table('trade_in_offers as t')->join('listings as l', 'l.listing_id', '=', 't.listing_id')
                ->where('l.seller_id', $user->user_id)->where('t.status', 'MENUNGGU')->count(),
        ];
        $ulasan = Review::with('reviewer', 'order.items.listing')->where('reviewee_id', $user->user_id)->orderByDesc('review_id')->limit(10)->get();
        $distribusi = DB::table('reviews')->where('reviewee_id', $user->user_id)->selectRaw('rating, COUNT(*) as n')->groupBy('rating')->pluck('n', 'rating');

        return view('profil.saya', compact('user', 'profil', 'ringkas', 'ulasan', 'distribusi'));
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'no_whatsapp' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/', Rule::unique('users', 'no_whatsapp')->ignore($user->user_id, 'user_id')],
            'kota' => 'required|string|max:100',
            'foto' => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('foto')) {
            $nama = 'profil-' . $user->user_id . '-' . time() . '.' . $request->file('foto')->extension();
            $request->file('foto')->move(public_path('uploads/profil'), $nama);
            $data['foto_profil'] = 'uploads/profil/' . $nama;
        }
        unset($data['foto']);

        $user->update($data);

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    /** Profil penjual: publik (Guest boleh membaca). */
    public function penjual(int $id)
    {
        $penjual = User::findOrFail($id);
        $listing = Listing::katalog()->where('seller_id', $id)->where('status', 'AKTIF')->orderByDesc('listing_id')->get();
        $ulasan = Review::with('reviewer', 'order.items.listing')->where('reviewee_id', $id)->orderByDesc('review_id')->limit(10)->get();
        $distribusi = DB::table('reviews')->where('reviewee_id', $id)->selectRaw('rating, COUNT(*) as n')->groupBy('rating')->pluck('n', 'rating');

        return view('profil.penjual', compact('penjual', 'listing', 'ulasan', 'distribusi'));
    }
}

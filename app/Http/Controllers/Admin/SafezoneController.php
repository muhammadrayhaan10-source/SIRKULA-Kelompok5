<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SafezoneRequest;
use App\Models\Safezone;
use Illuminate\Http\Request;

/** DATA MASTER M2 - SafeZone (titik serah terima terverifikasi). Resource controller. */
class SafezoneController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $safezone = Safezone::withCount(['listings', 'orders'])
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_lokasi', 'ilike', "%{$q}%")->orWhere('alamat', 'ilike', "%{$q}%")))
            ->orderBy('nama_lokasi')->paginate(8)->withQueryString();

        return view('admin.safezone.index', compact('safezone', 'q'));
    }

    public function create()
    {
        return view('admin.safezone.form', ['safezone' => new Safezone(['kota' => 'Surabaya', 'jam_buka' => '08:00', 'jam_tutup' => '21:00', 'is_verified' => true])]);
    }

    public function store(SafezoneRequest $request)
    {
        Safezone::create($request->validated() + ['is_verified' => $request->boolean('is_verified')]);

        return redirect()->route('admin.safezone.index')->with('success', 'SafeZone berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        return view('admin.safezone.form', ['safezone' => Safezone::findOrFail($id)]);
    }

    public function update(SafezoneRequest $request, int $id)
    {
        Safezone::findOrFail($id)->update($request->validated() + ['is_verified' => $request->boolean('is_verified')]);

        return redirect()->route('admin.safezone.index')->with('success', 'SafeZone berhasil diperbarui.');
    }

    /** SafeZone yang sudah dipakai barang / pesanan / serah terima tidak dapat dihapus (nonaktifkan verifikasinya). */
    public function destroy(int $id)
    {
        $z = Safezone::withCount(['listings', 'orders', 'handovers'])->findOrFail($id);

        if ($z->listings_count + $z->orders_count + $z->handovers_count > 0) {
            return back()->with('error', "SafeZone \"{$z->nama_lokasi}\" tidak dapat dihapus karena sudah dipakai ({$z->listings_count} barang, {$z->orders_count} pesanan, {$z->handovers_count} serah terima). Cabut verifikasinya bila tidak ingin dipakai lagi.");
        }

        $z->delete();

        return redirect()->route('admin.safezone.index')->with('success', 'SafeZone dihapus.');
    }
}

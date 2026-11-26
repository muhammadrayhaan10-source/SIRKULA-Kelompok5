<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\KategoriRequest;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** DATA MASTER M1 - Kategori Barang (resource controller; admin: CRUD, guest/user: baca lewat filter katalog). */
class KategoriController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = Category::withCount('listings')->with('parent')
            ->when($q !== '', fn ($w) => $w->where('nama_kategori', 'ilike', "%{$q}%"))
            ->orderBy('nama_kategori')->paginate(8)->withQueryString();

        return view('admin.kategori.index', compact('kategori', 'q'));
    }

    public function create()
    {
        return view('admin.kategori.form', ['kategori' => new Category(), 'induk' => Category::orderBy('nama_kategori')->get()]);
    }

    public function store(KategoriRequest $request)
    {
        $data = $request->validated();
        Category::create($data + ['slug' => Str::slug($data['nama_kategori'])]);

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(int $id)
    {
        $kategori = Category::findOrFail($id);

        return view('admin.kategori.form', ['kategori' => $kategori, 'induk' => Category::where('category_id', '<>', $id)->orderBy('nama_kategori')->get()]);
    }

    public function update(KategoriRequest $request, int $id)
    {
        $data = $request->validated();
        Category::findOrFail($id)->update($data + ['slug' => Str::slug($data['nama_kategori'])]);

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    /** Menghapus kategori yang masih dipakai barang / sub-kategori ditolak dengan pesan jelas. */
    public function destroy(int $id)
    {
        $kategori = Category::withCount('listings')->findOrFail($id);

        if ($kategori->listings_count > 0) {
            return back()->with('error', "Kategori \"{$kategori->nama_kategori}\" tidak dapat dihapus karena dipakai oleh {$kategori->listings_count} barang.");
        }
        if (Category::where('parent_id', $id)->exists()) {
            return back()->with('error', "Kategori \"{$kategori->nama_kategori}\" tidak dapat dihapus karena masih memiliki sub-kategori.");
        }

        $kategori->delete();

        return redirect()->route('admin.kategori.index')->with('success', 'Kategori dihapus.');
    }
}

@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Master: Kategori Barang', 'sub' => 'Data referensi kategori yang dipakai barang.', 'action' => '<a href="' . route('admin.kategori.create') . '" class="btn btn-primary">+ Tambah Kategori</a>'])
        <form method="GET" class="input-group mb-3" style="max-width: 420px;"><input name="q" value="{{ $q }}" class="form-control" placeholder="Cari kategori"><button class="btn btn-outline-primary">Cari</button></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>#</th><th>Kategori</th><th>Induk</th><th>Slug</th><th class="text-end">Jumlah barang</th><th></th></tr></thead><tbody>
            @forelse ($kategori as $k)
                <tr><td>{{ $loop->iteration + ($kategori->currentPage() - 1) * $kategori->perPage() }}</td><td>{{ $k->nama_kategori }}</td><td>{{ $k->parent?->nama_kategori ?? '-' }}</td><td>{{ $k->slug }}</td><td class="text-end">{{ $k->listings_count }}</td>
                    <td class="d-flex gap-1"><a href="{{ route('admin.kategori.edit', $k->category_id) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                        <form action="{{ route('admin.kategori.destroy', $k->category_id) }}" method="POST" onsubmit="return confirm('Hapus kategori {{ $k->nama_kategori }}?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada kategori.</td></tr>@endforelse
            </tbody></table></div></div>
        <div class="mt-3">{{ $kategori->links() }}</div>
    </div>
@endsection

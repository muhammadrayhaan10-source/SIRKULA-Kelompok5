@extends('layouts.app')
@section('title', $kategori->exists ? 'Ubah Kategori' : 'Tambah Kategori')
@section('content')
    <div class="container">
        @include('layouts.partials.page-title', ['title' => $kategori->exists ? 'Ubah Kategori' : 'Tambah Kategori'])
        <form action="{{ $kategori->exists ? route('admin.kategori.update', $kategori->category_id) : route('admin.kategori.store') }}" method="POST" class="card" style="max-width: 560px;"><div class="card-body">
            @csrf @if ($kategori->exists) @method('PUT') @endif
            <div class="mb-3"><label class="form-label">Nama kategori</label><input name="nama_kategori" value="{{ old('nama_kategori', $kategori->nama_kategori) }}" class="form-control @error('nama_kategori') is-invalid @enderror" required>@error('nama_kategori')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="mb-3"><label class="form-label">Kategori induk (opsional)</label>
                <select name="parent_id" class="form-select"><option value="">Tanpa induk</option>@foreach ($induk as $i)<option value="{{ $i->category_id }}" @selected(old('parent_id', $kategori->parent_id) == $i->category_id)>{{ $i->nama_kategori }}</option>@endforeach</select></div>
            <button class="btn btn-primary">Simpan</button> <a href="{{ route('admin.kategori.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div></form>
    </div>
@endsection

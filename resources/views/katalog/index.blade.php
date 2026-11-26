@extends('layouts.app')
@section('title', 'Katalog')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', [
            'title' => $tipe ? Fmt::tipe($tipe) : 'Katalog SIRKULA',
            'sub' => 'Sirkulasi barang hemat & cerdas: preloved, tukar tambah, dan sewa antar-komunitas.',
            'action' => (auth()->check() && auth()->user()->isUser()) ? '<a href="' . route('listing.create', ['tipe' => $tipe ?? 'PRELOVED']) . '" class="btn btn-primary">+ Pasang Listing</a>' : '',
        ])

        <ul class="nav tab-sirkula mb-4 gap-1">
            <li class="nav-item"><a class="nav-link {{ !$tipe ? 'active' : '' }}" href="{{ route('katalog.index', array_filter(['q' => $q, 'kategori' => $kategori])) }}">Semua</a></li>
            @foreach (['PRELOVED' => 'Preloved', 'TUKAR_TAMBAH' => 'Tukar Tambah', 'SEWA' => 'Sewa Barang'] as $k => $nama)
                <li class="nav-item"><a class="nav-link {{ $tipe === $k ? 'active' : '' }}" href="{{ route('katalog.index', array_filter(['tipe' => $k, 'q' => $q, 'kategori' => $kategori])) }}">{{ $nama }}</a></li>
            @endforeach
        </ul>

        <form method="GET" class="row g-2 mb-4">
            @if ($tipe)<input type="hidden" name="tipe" value="{{ $tipe }}">@endif
            <div class="col-12 col-md-5"><input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Cari kamera, tukar laptop, tenda..."></div>
            <div class="col-6 col-md-3">
                <select name="kategori" class="form-select">
                    <option value="">Semua kategori</option>
                    @foreach ($kategoriList as $k)
                        <option value="{{ $k->slug }}" @selected($kategori === $k->slug)>{{ $k->nama_kategori }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="urut" class="form-select">
                    @foreach (['terbaru' => 'Terbaru', 'termurah' => 'Termurah', 'termahal' => 'Termahal', 'populer' => 'Terpopuler'] as $k => $n)
                        <option value="{{ $k }}" @selected($urut === $k)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
        </form>

        <div class="row g-3">
            @forelse ($listing as $l)
                <div class="col-6 col-md-4 col-xl-3">@include('layouts.partials.listing-card', ['l' => $l])</div>
            @empty
                <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">Belum ada barang yang cocok dengan pencarianmu.</div></div></div>
            @endforelse
        </div>
        <div class="mt-4">{{ $listing->links() }}</div>
    </div>
@endsection

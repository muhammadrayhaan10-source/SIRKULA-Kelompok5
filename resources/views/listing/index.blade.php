@extends('layouts.app')
@section('title', 'Listing Saya')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', [
            'title' => 'Listing Saya', 'sub' => 'Kelola barang yang dijual, ditukar, dan disewakan.',
            'action' => '<a href="' . route('listing.create', ['tipe' => $tab]) . '" class="btn btn-primary">+ Tambah Barang Baru</a>',
        ])
        <ul class="nav tab-sirkula mb-4 gap-1">
            @foreach (['PRELOVED' => 'Preloved', 'SEWA' => 'Sewa Barang', 'TUKAR_TAMBAH' => 'Tukar Tambah'] as $k => $n)
                <li class="nav-item"><a class="nav-link {{ $tab === $k ? 'active' : '' }}" href="{{ route('listing.index', ['tab' => $k]) }}">{{ $n }}</a></li>
            @endforeach
        </ul>
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Barang aktif</div><div class="fs-4 fw-bold">{{ $ringkas['aktif'] }}</div></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Transaksi selesai</div><div class="fs-4 fw-bold">{{ $ringkas['selesai'] }}</div></div></div></div>
        </div>

        @if ($permintaan->count())
            <h5>Permintaan Baru ({{ $permintaan->count() }})</h5>
            @foreach ($permintaan as $p)
                <div class="card mb-2 border-primary"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    <div class="flex-grow-1"><strong>{{ $p->judul_barang }}</strong><div class="text-small text-muted">Pembeli {{ $p->nama_pembeli }} · {{ $p->kode_order }} · pendapatan {{ Fmt::rp($p->subtotal - $p->potongan_tukar_tambah) }}</div></div>
                    <a href="{{ route('pesanan.show', $p->order_id) }}" class="btn btn-sm btn-primary">Tanggapi</a>
                </div></div>
            @endforeach
        @endif
        @if ($berjalan->count())
            <h5 class="mt-3">Sedang Berjalan</h5>
            @foreach ($berjalan as $p)
                <div class="card mb-2"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    <div class="flex-grow-1"><strong>{{ $p->judul_barang }}</strong><div class="text-small text-muted">{{ $p->nama_pembeli }} · {{ $p->kode_order }}</div></div>
                    {!! Fmt::badge($p->status) !!}<a href="{{ route('pesanan.show', $p->order_id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                </div></div>
            @endforeach
        @endif
        @if ($tawaran->count())
            <h5 class="mt-3">Permintaan Tukar Tambah ({{ $tawaran->count() }})</h5>
            @foreach ($tawaran as $t)
                <div class="card mb-2"><div class="card-body">
                    <div class="d-flex justify-content-between"><strong>{{ $t->nama_pembeli }} menawar "{{ $t->nama_barang_tukar }}"</strong><span class="text-muted text-small">{{ Fmt::tgl($t->created_at) }}</span></div>
                    <div class="text-small">Untuk: {{ $t->judul_listing }} ({{ Fmt::rp($t->harga_listing) }}) · kondisi {{ Fmt::label($t->kondisi_barang) }} · estimasi {{ Fmt::rp($t->estimasi_nilai) }} · selisih bayar {{ Fmt::rp($t->selisih_bayar) }}</div>
                    @if ($t->deskripsi_barang)<div class="text-small text-muted">{{ $t->deskripsi_barang }}</div>@endif
                    <form action="{{ route('tawar.tanggapi', $t->offer_id) }}" method="POST" class="d-flex gap-2 mt-2">
                        @csrf
                        <input name="catatan_penjual" class="form-control form-control-sm" placeholder="Catatan untuk pembeli (opsional)">
                        <button name="terima" value="0" class="btn btn-sm btn-outline-danger">Tolak</button>
                        <button name="terima" value="1" class="btn btn-sm btn-primary">Terima</button>
                    </form>
                </div></div>
            @endforeach
        @endif

        <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-2">
            <h5 class="mb-0">Daftar Listing {{ Fmt::tipe($tab) }}</h5>
            <form method="GET" class="input-group" style="max-width: 320px;"><input type="hidden" name="tab" value="{{ $tab }}"><input name="q" value="{{ $q }}" class="form-control form-control-sm" placeholder="Cari judul"><button class="btn btn-sm btn-outline-primary">Cari</button></form>
        </div>
        <div class="row g-3">
            @forelse ($listing as $l)
                <div class="col-12 col-md-6 col-xl-4"><div class="card h-100"><div class="card-body d-flex gap-3">
                    <img src="{{ Fmt::gambar($l->gambar_utama) }}" style="width: 80px; height: 80px; object-fit: cover;" class="rounded" alt="">
                    <div class="flex-grow-1">
                        <a href="{{ route('katalog.show', $l->listing_id) }}" class="heading">{{ $l->judul }}</a>
                        <div class="text-primary fw-bold">{{ Fmt::rp($l->harga_tampil) }}@if ($l->tipe_layanan === 'SEWA') /hari @endif</div>
                        <div class="text-small">Stok {{ $l->stok }} · {!! Fmt::badge($l->status) !!}</div>
                        <div class="mt-2 d-flex gap-1">
                            <a href="{{ route('listing.edit', $l->listing_id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                            @if (in_array($l->status, ['DRAFT', 'DITOLAK']))
                                <form action="{{ route('listing.ajukan', $l->listing_id) }}" method="POST">@csrf<button class="btn btn-sm btn-primary">Ajukan ke Admin</button></form>
                            @elseif (in_array($l->status, ['AKTIF', 'NONAKTIF']))
                                <form action="{{ route('listing.status', $l->listing_id) }}" method="POST">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-secondary">{{ $l->status === 'AKTIF' ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            @endif
                            <form action="{{ route('listing.destroy', $l->listing_id) }}" method="POST" onsubmit="return confirm('Hapus listing ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                        </div>
                    </div>
                </div></div></div>
            @empty
                <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">Belum ada listing. Klik "Tambah Barang Baru".</div></div></div>
            @endforelse
        </div>
        <div class="mt-3">{{ $listing->links() }}</div>
    </div>
@endsection

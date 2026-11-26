@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Halo, ' . auth()->user()->nama, 'sub' => 'Ringkasan aktivitas sirkulasi barangmu.'])

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><a href="{{ route('dompet.index') }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Saldo SirkulaPay</div><div class="fs-5 fw-bold text-primary">{{ Fmt::rp($stat['saldo']) }}</div></div></a></div>
            <div class="col-6 col-md-3"><a href="{{ route('pesanan.index', ['peran' => 'beli', 'status' => 'MENUNGGU_PEMBAYARAN']) }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Perlu dibayar</div><div class="fs-4 fw-bold {{ $stat['perlu_bayar'] ? 'text-warning' : '' }}">{{ $stat['perlu_bayar'] }}</div></div></a></div>
            <div class="col-6 col-md-3"><a href="{{ route('pesanan.index', ['peran' => 'beli']) }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Pembelian / sewa berjalan</div><div class="fs-4 fw-bold">{{ $stat['pembelian_aktif'] }}</div></div></a></div>
            <div class="col-6 col-md-3"><a href="{{ route('keranjang.index') }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Isi keranjang</div><div class="fs-4 fw-bold">{{ $stat['keranjang'] }}</div></div></a></div>
            <div class="col-6 col-md-3"><a href="{{ route('listing.index') }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Pesanan perlu ditanggapi</div><div class="fs-4 fw-bold {{ $stat['perlu_ditanggapi'] ? 'text-warning' : '' }}">{{ $stat['perlu_ditanggapi'] }}</div></div></a></div>
            <div class="col-6 col-md-3"><a href="{{ route('pesanan.index', ['peran' => 'jual']) }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Penjualan berjalan</div><div class="fs-4 fw-bold">{{ $stat['penjualan_aktif'] }}</div></div></a></div>
            <div class="col-6 col-md-3"><a href="{{ route('listing.index', ['tab' => 'TUKAR_TAMBAH']) }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Tawaran tukar tambah masuk</div><div class="fs-4 fw-bold {{ $stat['tawaran_masuk'] ? 'text-warning' : '' }}">{{ $stat['tawaran_masuk'] }}</div></div></a></div>
            <div class="col-6 col-md-3"><a href="{{ route('listing.index') }}" class="card h-100"><div class="card-body"><div class="text-muted text-small">Listing aktif / diajukan</div><div class="fs-4 fw-bold">{{ $stat['listing_aktif'] }} <span class="text-muted fs-6">/ {{ $stat['listing_diajukan'] }}</span></div></div></a></div>
        </div>

        @foreach ($ditolak as $p)
            <div class="alert alert-danger">Listing <strong>{{ $p->listing->judul }}</strong> ditolak admin: {{ $p->catatan_admin }} <a href="{{ route('listing.edit', $p->listing_id) }}" class="alert-link">Perbaiki &amp; ajukan ulang</a></div>
        @endforeach

        <div class="row g-4">
            <div class="col-12 col-lg-7"><div class="card"><div class="card-body">
                <h6>Transaksi terbaru</h6>
                @forelse ($terbaru as $o)
                    <div class="d-flex justify-content-between border-bottom py-2 align-items-center">
                        <div><a href="{{ route('pesanan.show', $o->order_id) }}" class="heading">{{ \Illuminate\Support\Str::limit($o->judul_barang, 40) }}</a>
                            <div class="text-small text-muted">{{ $o->kode_order }} · {{ Fmt::tipe($o->tipe_layanan) }} · {{ (int) $o->buyer_id === (int) auth()->id() ? 'sebagai pembeli' : 'sebagai penjual' }}</div></div>
                        {!! Fmt::badge($o->status) !!}
                    </div>
                @empty
                    <div class="text-muted">Belum ada transaksi. <a href="{{ route('katalog.index') }}">Mulai belanja</a></div>
                @endforelse
            </div></div></div>
            <div class="col-12 col-lg-5"><div class="card"><div class="card-body">
                <h6>Notifikasi terbaru</h6>
                @forelse ($notif as $n)<div class="border-bottom py-2"><strong>{{ $n->judul }}</strong><div class="text-small">{{ $n->isi }}</div></div>@empty<div class="text-muted">Belum ada notifikasi.</div>@endforelse
                <a href="{{ route('notifikasi.index') }}" class="text-small">Semua notifikasi →</a>
            </div></div></div>
        </div>
    </div>
@endsection

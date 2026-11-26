@extends('layouts.app')
@section('title', 'Riwayat Transaksi')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Riwayat Transaksi', 'sub' => 'Pantau pembelian, penjualan, tukar tambah, dan sewa secara real-time.'])

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Saldo SirkulaPay</div><div class="fs-5 fw-bold text-primary">{{ Fmt::rp($saldo) }}</div><a href="{{ route('dompet.index') }}" class="text-small">Tarik dana →</a></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Total pendapatan penjualan</div><div class="fs-5 fw-bold">{{ Fmt::rp($totalJual) }}</div></div></div></div>
        </div>

        <ul class="nav tab-sirkula mb-3 gap-1">
            <li class="nav-item"><a class="nav-link {{ $peran === 'beli' ? 'active' : '' }}" href="{{ route('pesanan.index', ['peran' => 'beli']) }}">Pembelian Saya</a></li>
            <li class="nav-item"><a class="nav-link {{ $peran === 'jual' ? 'active' : '' }}" href="{{ route('pesanan.index', ['peran' => 'jual']) }}">Penjualan Saya</a></li>
        </ul>
        <form method="GET" class="row g-2 mb-3">
            <input type="hidden" name="peran" value="{{ $peran }}">
            <div class="col-6 col-md-3">
                <select name="tipe" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua layanan</option>
                    @foreach (['PRELOVED', 'TUKAR_TAMBAH', 'SEWA'] as $t)<option value="{{ $t }}" @selected($tipe === $t)>{{ Fmt::tipe($t) }}</option>@endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    @foreach (['MENUNGGU_PEMBAYARAN', 'DIBAYAR', 'MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN', 'SELESAI', 'DIBATALKAN', 'SENGKETA'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ Fmt::label($s) }}</option>@endforeach
                </select>
            </div>
        </form>

        @forelse ($pesanan as $p)
            <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                <img src="{{ Fmt::gambar($p->gambar_utama) }}" style="width: 72px; height: 72px; object-fit: cover;" class="rounded" alt="">
                <div class="flex-grow-1">
                    <div class="text-small text-muted">{{ Fmt::tipe($p->tipe_layanan) }} · {{ $p->kode_order }} · {{ Fmt::tgl($p->created_at) }}</div>
                    <a href="{{ route('pesanan.show', $p->order_id) }}" class="heading">{{ $p->judul_barang }}@if ($p->jumlah_item > 1) +{{ $p->jumlah_item - 1 }} lainnya @endif</a>
                    <div class="text-small">{{ $peran === 'beli' ? 'Penjual: ' . $p->nama_penjual : 'Pembeli: ' . $p->nama_pembeli }}</div>
                </div>
                <div class="text-end">
                    {!! Fmt::badge($p->status) !!}
                    <div class="fw-bold mt-1">{{ Fmt::rp($peran === 'beli' ? $p->total_bayar : $p->subtotal - $p->potongan_tukar_tambah) }}</div>
                    <div class="mt-1">
                        @if ($peran === 'beli' && $p->status === 'MENUNGGU_PEMBAYARAN')<a href="{{ route('pesanan.bayar', $p->order_id) }}" class="btn btn-sm btn-primary">Bayar</a>@endif
                        <a href="{{ route('pesanan.show', $p->order_id) }}" class="btn btn-sm btn-outline-primary">Detail</a>
                    </div>
                </div>
            </div></div>
        @empty
            <div class="card"><div class="card-body text-center text-muted py-5">Belum ada transaksi.</div></div>
        @endforelse
        {{ $pesanan->links() }}
    </div>
@endsection

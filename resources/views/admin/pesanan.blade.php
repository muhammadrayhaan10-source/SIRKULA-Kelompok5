@extends('layouts.app')
@section('title', 'Semua Transaksi')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Semua Transaksi'])
        <form method="GET" class="row g-2 mb-3"><div class="col-12 col-md-4"><input name="q" value="{{ $q }}" class="form-control" placeholder="Kode / barang"></div>
            <div class="col-6 col-md-3"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (['MENUNGGU_PEMBAYARAN', 'DIBAYAR', 'MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN', 'SELESAI', 'DIBATALKAN', 'SENGKETA'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ Fmt::label($s) }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Kode</th><th>Barang</th><th>Layanan</th><th>Pembeli</th><th>Penjual</th><th>Status</th><th class="text-end">Total</th><th>Tanggal</th></tr></thead><tbody>
            @foreach ($pesanan as $o)<tr><td>{{ $o->kode_order }}</td><td>{{ \Illuminate\Support\Str::limit($o->judul_barang, 30) }}</td><td>{{ Fmt::tipe($o->tipe_layanan) }}</td><td>{{ $o->nama_pembeli }}</td><td>{{ $o->nama_penjual }}</td><td>{!! Fmt::badge($o->status) !!}</td><td class="text-end">{{ Fmt::rp($o->total_bayar) }}</td><td>{{ Fmt::tgl($o->created_at) }}</td></tr>@endforeach
        </tbody></table></div></div>
        <div class="mt-3">{{ $pesanan->links() }}</div>
    </div>
@endsection

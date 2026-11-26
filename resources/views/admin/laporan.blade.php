@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Laporan Transaksi Selesai', 'sub' => 'Rekap order SELESAI dengan Query Builder (join, groupBy, SUM/COUNT).'])
        <form method="GET" class="row g-2 mb-3"><div class="col-6 col-md-3"><input type="date" name="dari" value="{{ $dari }}" class="form-control"></div><div class="col-6 col-md-3"><input type="date" name="sampai" value="{{ $sampai }}" class="form-control"></div><div class="col-12 col-md-2"><button class="btn btn-primary w-100">Tampilkan</button></div></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Layanan</th><th class="text-end">Jumlah order</th><th class="text-end">Subtotal</th><th class="text-end">Diskon voucher</th><th class="text-end">Pendapatan platform</th><th class="text-end">Total dibayar</th></tr></thead><tbody>
            @forelse ($laporan as $r)<tr><td>{{ Fmt::tipe($r->tipe_layanan) }}</td><td class="text-end">{{ $r->jumlah_order }}</td><td class="text-end">{{ Fmt::rp($r->total_subtotal) }}</td><td class="text-end">{{ Fmt::rp($r->total_diskon) }}</td><td class="text-end">{{ Fmt::rp($r->pendapatan_platform) }}</td><td class="text-end">{{ Fmt::rp($r->total_dibayar) }}</td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada transaksi selesai pada periode ini.</td></tr>@endforelse
            @if ($laporan->count())<tr class="fw-bold"><td>Total</td><td class="text-end">{{ $laporan->sum('jumlah_order') }}</td><td class="text-end">{{ Fmt::rp($laporan->sum('total_subtotal')) }}</td><td class="text-end">{{ Fmt::rp($laporan->sum('total_diskon')) }}</td><td class="text-end">{{ Fmt::rp($laporan->sum('pendapatan_platform')) }}</td><td class="text-end">{{ Fmt::rp($laporan->sum('total_dibayar')) }}</td></tr>@endif
        </tbody></table></div></div>
        <div class="row g-4 mt-1">
            <div class="col-12 col-lg-7"><div class="card"><div class="card-body"><h6>Per kategori barang</h6><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Kategori</th><th class="text-end">Order</th><th class="text-end">Unit</th><th class="text-end">Nilai</th></tr></thead><tbody>
                @forelse ($perKategori as $r)<tr><td>{{ $r->nama_kategori }}</td><td class="text-end">{{ $r->jumlah_order }}</td><td class="text-end">{{ $r->jumlah_unit }}</td><td class="text-end">{{ Fmt::rp($r->nilai) }}</td></tr>@empty<tr><td colspan="4" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
            </tbody></table></div></div></div></div>
            <div class="col-12 col-lg-5"><div class="card"><div class="card-body"><h6>Penjual terbaik</h6><div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Penjual</th><th class="text-end">Order</th><th class="text-end">Pendapatan</th></tr></thead><tbody>
                @forelse ($topPenjual as $r)<tr><td>{{ $r->nama }}</td><td class="text-end">{{ $r->jumlah_order }}</td><td class="text-end">{{ Fmt::rp($r->pendapatan) }}</td></tr>@empty<tr><td colspan="3" class="text-center text-muted">Tidak ada data.</td></tr>@endforelse
            </tbody></table></div></div></div></div>
        </div>
    </div>
@endsection

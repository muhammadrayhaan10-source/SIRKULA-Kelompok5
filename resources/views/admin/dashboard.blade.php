@extends('layouts.app')
@section('title', 'Dashboard Admin')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Dashboard Admin', 'sub' => 'Ringkasan platform SIRKULA'])
        <div class="row g-3 mb-4">
            @foreach ([
                ['Pengguna', $stat['user'], ''], ['Listing aktif', $stat['listing'], ''], ['Total pesanan', $stat['order'], ''], ['Pesanan selesai', $stat['selesai'], ''],
                ['Nilai transaksi (GMV)', Fmt::rp($stat['gmv']), ''], ['Pendapatan platform', Fmt::rp($stat['pendapatan']), 'text-primary'], ['Dana di escrow', Fmt::rp($stat['escrow']), ''],
                ['Pengajuan listing', $stat['pengajuan'], $stat['pengajuan'] ? 'text-warning' : ''], ['Tiket terbuka', $stat['tiket'], $stat['tiket'] ? 'text-warning' : ''], ['Penarikan menunggu', $stat['penarikan'], $stat['penarikan'] ? 'text-warning' : ''], ['Sengketa', $stat['sengketa'], $stat['sengketa'] ? 'text-danger' : ''],
            ] as [$l, $v, $c])
                <div class="col-6 col-md-4 col-xl"><div class="card h-100"><div class="card-body"><div class="text-muted text-small">{{ $l }}</div><div class="fs-5 fw-bold {{ $c }}">{{ $v }}</div></div></div></div>
            @endforeach
        </div>
        <div class="row g-4">
            <div class="col-12 col-lg-7"><div class="card h-100"><div class="card-body"><h6>Nilai transaksi selesai per bulan</h6><div style="height: 260px;"><canvas id="chartBulanan"></canvas></div></div></div></div>
            <div class="col-12 col-lg-5"><div class="card h-100"><div class="card-body"><h6>Listing aktif per layanan</h6><div style="height: 260px;"><canvas id="chartLayanan"></canvas></div></div></div></div>
            <div class="col-12 col-lg-7"><div class="card"><div class="card-body"><h6>Transaksi terbaru</h6>
                <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Kode</th><th>Barang</th><th>Layanan</th><th>Status</th><th class="text-end">Total</th></tr></thead><tbody>
                @foreach ($terbaru as $o)<tr><td>{{ $o->kode_order }}</td><td>{{ \Illuminate\Support\Str::limit($o->judul_barang, 32) }}</td><td>{{ Fmt::tipe($o->tipe_layanan) }}</td><td>{!! Fmt::badge($o->status) !!}</td><td class="text-end">{{ Fmt::rp($o->total_bayar) }}</td></tr>@endforeach
                </tbody></table></div></div></div></div>
            <div class="col-12 col-lg-5"><div class="card"><div class="card-body"><h6>Tiket aktif</h6>
                @forelse ($tiketBaru as $t)<div class="border-bottom py-1"><a href="{{ route('tiket.show', $t->ticket_id) }}">#{{ $t->nomor_tiket }}</a> {!! Fmt::badge($t->prioritas) !!}<div class="text-small text-muted">{{ $t->subjek }}</div></div>@empty<div class="text-muted">Tidak ada tiket aktif.</div>@endforelse
            </div></div></div>
        </div>
    </div>
@endsection
@push('scripts')
<script>
    new Chart(document.getElementById('chartBulanan'), {type: 'bar', data: {labels: @json($bulanan->keys()), datasets: [{label: 'Rp', data: @json($bulanan->values()), backgroundColor: '#10b981'}]}, options: {maintainAspectRatio: false, legend: {display: false}}});
    new Chart(document.getElementById('chartLayanan'), {type: 'doughnut', data: {labels: @json($perLayanan->keys()), datasets: [{data: @json($perLayanan->values()), backgroundColor: ['#10b981', '#f59e0b', '#38bdf8']}]}, options: {maintainAspectRatio: false}});
</script>
@endpush

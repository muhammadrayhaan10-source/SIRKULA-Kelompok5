@extends('layouts.app')
@section('title', 'Penarikan Dana')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Penarikan Dana'])
        <ul class="nav tab-sirkula mb-3 gap-1">@foreach (['DIPROSES', 'BERHASIL', 'GAGAL', 'DIBATALKAN', 'SEMUA'] as $s)<li class="nav-item"><a class="nav-link {{ $status === $s ? 'active' : '' }}" href="{{ route('admin.penarikan.index', ['status' => $s]) }}">{{ Fmt::label($s) }}</a></li>@endforeach</ul>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>#</th><th>Pengguna</th><th>Tujuan</th><th class="text-end">Jumlah</th><th class="text-end">Biaya</th><th>Status</th><th>Diminta</th><th></th></tr></thead><tbody>
            @forelse ($penarikan as $w)
                <tr><td>{{ $w->withdraw_id }}</td><td>{{ $w->nama_user }}</td><td>{{ $w->provider }} {{ $w->nomor_ewallet }}<div class="text-small text-muted">a.n. {{ $w->atas_nama }}</div></td><td class="text-end">{{ Fmt::rp($w->jumlah) }}</td><td class="text-end">{{ Fmt::rp($w->biaya_admin) }}</td><td>{!! Fmt::badge($w->status) !!}</td><td>{{ Fmt::tglJam($w->diminta_at) }}</td>
                    <td>@if ($w->status === 'DIPROSES')<form action="{{ route('admin.penarikan.proses', $w->withdraw_id) }}" method="POST" class="d-flex gap-1">@csrf<button name="aksi" value="BERHASIL" class="btn btn-sm btn-primary">Berhasil</button><button name="aksi" value="GAGAL" class="btn btn-sm btn-outline-danger">Gagal</button></form>@endif</td></tr>
            @empty<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data.</td></tr>@endforelse
        </tbody></table></div></div>
        <div class="mt-3">{{ $penarikan->links() }}</div>
    </div>
@endsection

@extends('layouts.app')
@section('title', 'Pengajuan Listing')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Transaksi: Pengajuan Listing', 'sub' => 'Pengguna (Role 2) mengajukan, admin (Role 1) menyetujui atau menolak.'])
        <ul class="nav tab-sirkula mb-3 gap-1">@foreach (['MENUNGGU', 'DISETUJUI', 'DITOLAK', 'SEMUA'] as $s)<li class="nav-item"><a class="nav-link {{ $status === $s ? 'active' : '' }}" href="{{ route('admin.pengajuan.index', ['status' => $s]) }}">{{ Fmt::label($s) }}</a></li>@endforeach</ul>
        @forelse ($pengajuan as $p)
            <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3">
                <img src="{{ Fmt::gambar($p->listing->gambar_utama) }}" style="width: 90px; height: 90px; object-fit: cover;" class="rounded" alt="">
                <div class="flex-grow-1">
                    <a href="{{ route('katalog.show', $p->listing_id) }}" class="heading">{{ $p->listing->judul }}</a> {!! Fmt::badge($p->status) !!}
                    <div class="text-small text-muted">{{ Fmt::tipe($p->listing->tipe_layanan) }} · {{ $p->listing->nama_kategori }} · {{ Fmt::rp($p->listing->harga_tampil) }} · diajukan {{ $p->pengaju->nama }}, {{ Fmt::tglJam($p->created_at) }}</div>
                    <div class="text-small">{{ \Illuminate\Support\Str::limit($p->listing->deskripsi, 160) }}</div>
                    @if ($p->status !== 'MENUNGGU')<div class="text-small mt-1">Ditinjau {{ $p->peninjau?->nama }} · {{ Fmt::tglJam($p->ditinjau_at) }}@if ($p->catatan_admin) · {{ $p->catatan_admin }}@endif</div>@endif
                </div>
                @if ($p->status === 'MENUNGGU')
                    <form action="{{ route('admin.pengajuan.tinjau', $p->pengajuan_id) }}" method="POST" style="min-width: 260px;">
                        @csrf
                        <input name="catatan_admin" class="form-control form-control-sm mb-2" placeholder="Catatan (wajib bila menolak)">
                        <div class="d-flex gap-2"><button name="keputusan" value="SETUJU" class="btn btn-sm btn-primary flex-fill">Setujui</button><button name="keputusan" value="TOLAK" class="btn btn-sm btn-outline-danger flex-fill">Tolak</button></div>
                    </form>
                @endif
            </div></div>
        @empty<div class="card"><div class="card-body text-center text-muted py-5">Tidak ada pengajuan.</div></div>@endforelse
        {{ $pengajuan->links() }}
    </div>
@endsection

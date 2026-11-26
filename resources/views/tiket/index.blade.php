@extends('layouts.app')
@section('title', 'Tiket Bantuan')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', [
            'title' => 'Pusat Bantuan', 'sub' => $staf ? 'Antrean tiket pengguna (CS Sirkula).' : 'Laporkan kendala transaksi, misalnya keterlambatan pengembalian barang sewa.',
            'action' => $staf ? '' : '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTiket">+ Buat Tiket</button>',
        ])
        <ul class="nav tab-sirkula mb-3 gap-1">
            <li class="nav-item"><a class="nav-link {{ !$status ? 'active' : '' }}" href="{{ route('tiket.index') }}">Semua</a></li>
            @foreach (['TERBUKA', 'DIPROSES', 'SELESAI', 'DITUTUP'] as $s)<li class="nav-item"><a class="nav-link {{ $status === $s ? 'active' : '' }}" href="{{ route('tiket.index', ['status' => $s]) }}">{{ Fmt::label($s) }}</a></li>@endforeach
        </ul>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>No. Tiket</th><th>Subjek</th><th>Kategori</th>@if ($staf)<th>Pengguna</th>@endif<th>Prioritas</th><th>Status</th><th>Dibuat</th><th></th></tr></thead>
            <tbody>
            @forelse ($tiket as $t)
                <tr><td><strong>#{{ $t->nomor_tiket }}</strong></td><td>{{ $t->subjek }}@if ($t->kode_order)<div class="text-small text-muted">{{ $t->kode_order }}</div>@endif</td><td>{{ Fmt::label($t->kategori) }}</td>
                    @if ($staf)<td>{{ $t->nama_user }}</td>@endif
                    <td>{!! Fmt::badge($t->prioritas) !!}</td><td>{!! Fmt::badge($t->status) !!}</td><td>{{ Fmt::tgl($t->created_at) }}</td>
                    <td><a href="{{ route('tiket.show', $t->ticket_id) }}" class="btn btn-sm btn-outline-primary">Buka</a></td></tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada tiket.</td></tr>
            @endforelse
            </tbody></table></div></div>
        <div class="mt-3">{{ $tiket->links() }}</div>
    </div>
@endsection
@push('modals')
    @unless ($staf)
    <div class="modal fade" id="modalTiket" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form action="{{ route('tiket.store') }}" method="POST">@csrf
            <div class="modal-header"><h5 class="modal-title">Buat Tiket Bantuan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">Kategori</label><select name="kategori" class="form-select">@foreach (['KENDALA_ESCROW', 'KENDALA_PEMBAYARAN', 'BARANG_TIDAK_SESUAI', 'KETERLAMBATAN_SEWA', 'TUKAR_TAMBAH', 'AKUN', 'LAINNYA'] as $k)<option value="{{ $k }}">{{ Fmt::label($k) }}</option>@endforeach</select></div>
                <div class="mb-2"><label class="form-label">Pesanan terkait (opsional)</label><select name="order_id" class="form-select"><option value="">—</option>@foreach ($pesananSaya as $o)<option value="{{ $o->order_id }}">{{ $o->kode_order }} · {{ \Illuminate\Support\Str::limit($o->judul_barang, 30) }}</option>@endforeach</select></div>
                <div class="mb-2"><label class="form-label">Subjek</label><input name="subjek" class="form-control" required maxlength="150"></div>
                <div class="mb-2"><label class="form-label">Prioritas</label><select name="prioritas" class="form-select"><option>RENDAH</option><option selected>SEDANG</option><option>TINGGI</option></select></div>
                <div class="mb-2"><label class="form-label">Ceritakan kendala</label><textarea name="deskripsi" rows="4" class="form-control" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Kirim Tiket</button></div>
        </form></div></div></div>
    @endunless
@endpush

@extends('layouts.app')
@section('title', 'SafeZone')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Master: SafeZone Verified', 'sub' => 'Titik kumpul aman untuk serah terima barang.', 'action' => '<a href="' . route('admin.safezone.create') . '" class="btn btn-primary">+ Tambah SafeZone</a>'])
        <form method="GET" class="input-group mb-3" style="max-width: 420px;"><input name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama / alamat"><button class="btn btn-outline-primary">Cari</button></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Lokasi</th><th>Jenis</th><th>Jam</th><th>Dipakai</th><th>Verifikasi</th><th></th></tr></thead><tbody>
            @forelse ($safezone as $z)
                <tr><td><strong>{{ $z->nama_lokasi }}</strong><div class="text-small text-muted">{{ $z->alamat }}, {{ $z->kota }}</div></td><td>{{ Fmt::label($z->jenis) }}</td><td>{{ substr((string) $z->jam_buka, 0, 5) }}–{{ substr((string) $z->jam_tutup, 0, 5) }}</td>
                    <td class="text-small">{{ $z->listings_count }} barang · {{ $z->orders_count }} pesanan</td>
                    <td>{!! $z->is_verified ? '<span class="badge bg-success">Ya</span>' : '<span class="badge bg-secondary">Belum</span>' !!}</td>
                    <td class="d-flex gap-1"><a href="{{ route('admin.safezone.edit', $z->safezone_id) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                        <form action="{{ route('admin.safezone.destroy', $z->safezone_id) }}" method="POST" onsubmit="return confirm('Hapus SafeZone ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
            @empty<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada SafeZone.</td></tr>@endforelse
            </tbody></table></div></div>
        <div class="mt-3">{{ $safezone->links() }}</div>
    </div>
@endsection

@extends('layouts.app')
@section('title', 'Master: Barang')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Master: Barang', 'sub' => 'Setujui, tolak, atau nonaktifkan listing yang melanggar ketentuan.'])
        <form method="GET" class="row g-2 mb-3"><div class="col-12 col-md-4"><input name="q" value="{{ $q }}" class="form-control" placeholder="Cari judul"></div>
            <div class="col-6 col-md-3"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (['DRAFT', 'DIAJUKAN', 'AKTIF', 'TERJUAL', 'DISEWA', 'NONAKTIF', 'DITOLAK'] as $s)<option @selected($status === $s)>{{ $s }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Barang</th><th>Penjual</th><th>Layanan</th><th>Harga</th><th>Status</th><th></th></tr></thead><tbody>
            @foreach ($listing as $l)
                <tr><td><a href="{{ route('katalog.show', $l->listing_id) }}">{{ \Illuminate\Support\Str::limit($l->judul, 40) }}</a></td><td>{{ $l->nama_penjual }}</td><td>{{ Fmt::tipe($l->tipe_layanan) }}</td><td>{{ Fmt::rp($l->harga_tampil) }}</td><td>{!! Fmt::badge($l->status) !!}</td>
                    <td><form action="{{ route('admin.listing.status', $l->listing_id) }}" method="POST" class="d-flex gap-1">@csrf @method('PATCH')
                        <button name="status" value="AKTIF" class="btn btn-sm btn-outline-success">Setujui</button><button name="status" value="DITOLAK" class="btn btn-sm btn-outline-danger">Tolak</button><button name="status" value="NONAKTIF" class="btn btn-sm btn-outline-secondary">Nonaktifkan</button></form>
                        <form action="{{ route('admin.listing.destroy', $l->listing_id) }}" method="POST" class="mt-1" onsubmit="return confirm('Hapus listing ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
            @endforeach
        </tbody></table></div></div>
        <div class="mt-3">{{ $listing->links() }}</div>
    </div>
@endsection

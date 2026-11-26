@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Manajemen Pengguna'])
        <form method="GET" class="input-group mb-3" style="max-width: 420px;"><input name="q" value="{{ $q }}" class="form-control" placeholder="Cari nama / email"><button class="btn btn-outline-primary">Cari</button></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Email</th><th>Kota</th><th>Rating</th><th>Saldo</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
            @foreach ($user as $u)
                <tr><form action="{{ route('admin.user.update', $u->user_id) }}" method="POST">@csrf @method('PUT')
                    <td>{{ $u->nama }}<div class="text-small text-muted">{{ $u->no_whatsapp }}</div></td><td>{{ $u->email }}</td><td>{{ $u->kota }}</td>
                    <td>★ {{ number_format($u->rating_rata, 1) }} ({{ $u->jumlah_ulasan }})</td><td>{{ Fmt::rp($u->saldo) }}</td>
                    <td><select name="role_id" class="form-select form-select-sm">@foreach ($roles as $r)<option value="{{ $r->role_id }}" @selected($u->role_id == $r->role_id)>{{ $r->nama }}</option>@endforeach</select></td>
                    <td><select name="status_akun" class="form-select form-select-sm">@foreach (['AKTIF', 'SUSPEND', 'NONAKTIF'] as $s)<option @selected($u->status_akun === $s)>{{ $s }}</option>@endforeach</select></td>
                    <td><button class="btn btn-sm btn-primary">Simpan</button></td></form></tr>
            @endforeach
            </tbody></table></div></div>
        <div class="mt-3">{{ $user->links() }}</div>
    </div>
@endsection

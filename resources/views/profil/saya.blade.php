@extends('layouts.app')
@section('title', 'Profil Saya')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Profil Saya', 'sub' => $user->email . ' · ' . $user->role->nama])
        <div class="row g-4">
            <div class="col-12 col-lg-5">
                <div class="card mb-4"><div class="card-body text-center">
                    <img src="{{ $user->foto_profil ? asset($user->foto_profil) : asset('img/profile/profile-9.webp') }}" class="rounded-circle mb-2" style="width: 96px; height: 96px; object-fit: cover;" alt="">
                    <h5 class="mb-0">{{ $user->nama }}</h5>
                    <div class="text-muted">{{ $user->kota }}</div>
                    <div class="d-flex justify-content-around mt-3">
                        <div><div class="fs-5 fw-bold text-warning">★ {{ number_format($profil->rating_rata, 1) }}</div><div class="text-small text-muted">{{ $profil->jumlah_ulasan }} ulasan</div></div>
                        <div><div class="fs-5 fw-bold">{{ $profil->transaksi_selesai }}</div><div class="text-small text-muted">transaksi selesai</div></div>
                    </div>
                </div></div>
                @if ($user->isUser())
                <div class="card mb-4"><div class="card-body">
                    <h6>Aktivitas Sirkular</h6>
                    <div class="row g-2 text-center">
                        <div class="col-4"><a href="{{ route('listing.index') }}" class="d-block border rounded p-2"><div class="fs-4 fw-bold">{{ $ringkas['listing'] }}</div><div class="text-small">Listing aktif</div></a></div>
                        <div class="col-4"><a href="{{ route('listing.index', ['tab' => 'SEWA']) }}" class="d-block border rounded p-2"><div class="fs-4 fw-bold">{{ $ringkas['disewa'] }}</div><div class="text-small">Sedang disewa</div></a></div>
                        <div class="col-4"><a href="{{ route('listing.index', ['tab' => 'TUKAR_TAMBAH']) }}" class="d-block border rounded p-2"><div class="fs-4 fw-bold">{{ $ringkas['tukar'] }}</div><div class="text-small">Tukar tambah</div></a></div>
                    </div>
                    <div class="mt-3 text-small">Saldo SirkulaPay: <strong>{{ Fmt::rp($profil->saldo) }}</strong> · <a href="{{ route('dompet.index') }}">Kelola</a></div>
                </div></div>
                @endif
                <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="card"><div class="card-body">
                    @csrf @method('PUT')
                    <h6>Ubah Profil</h6>
                    <div class="mb-2"><label class="form-label">Nama</label><input name="nama" value="{{ old('nama', $user->nama) }}" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">WhatsApp</label><input name="no_whatsapp" value="{{ old('no_whatsapp', $user->no_whatsapp) }}" class="form-control" required></div>
                    <div class="mb-2"><label class="form-label">Kota</label><input name="kota" value="{{ old('kota', $user->kota) }}" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label">Foto profil</label><input type="file" name="foto" accept="image/*" class="form-control"></div>
                    <button class="btn btn-primary">Simpan</button>
                </div></form>
            </div>
            <div class="col-12 col-lg-7">@include('profil._ulasan', ['rata' => $profil->rating_rata])</div>
        </div>
    </div>
@endsection

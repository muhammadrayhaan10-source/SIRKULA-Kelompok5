@extends('layouts.app')
@section('title', $safezone->exists ? 'Ubah SafeZone' : 'Tambah SafeZone')
@section('content')
    @php use App\Support\Fmt; $e = fn ($f) => old($f, $safezone->$f); @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => $safezone->exists ? 'Ubah SafeZone' : 'Tambah SafeZone'])
        <form action="{{ $safezone->exists ? route('admin.safezone.update', $safezone->safezone_id) : route('admin.safezone.store') }}" method="POST" class="card" style="max-width: 640px;"><div class="card-body">
            @csrf @if ($safezone->exists) @method('PUT') @endif
            <div class="mb-3"><label class="form-label">Nama lokasi</label><input name="nama_lokasi" value="{{ $e('nama_lokasi') }}" class="form-control @error('nama_lokasi') is-invalid @enderror" required>@error('nama_lokasi')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="row g-2 mb-3">
                <div class="col-md-6"><label class="form-label">Jenis</label><select name="jenis" class="form-select">@foreach (['FOODCOURT', 'TAMAN', 'MALL', 'KAMPUS', 'LAINNYA'] as $j)<option value="{{ $j }}" @selected($e('jenis') === $j)>{{ Fmt::label($j) }}</option>@endforeach</select></div>
                <div class="col-md-6"><label class="form-label">Kota</label><input name="kota" value="{{ $e('kota') }}" class="form-control" required></div>
            </div>
            <div class="mb-3"><label class="form-label">Alamat</label><input name="alamat" value="{{ $e('alamat') }}" class="form-control @error('alamat') is-invalid @enderror" required>@error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="row g-2 mb-3">
                <div class="col-md-3"><label class="form-label">Jam buka</label><input type="time" name="jam_buka" value="{{ substr((string) $e('jam_buka'), 0, 5) }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Jam tutup</label><input type="time" name="jam_tutup" value="{{ substr((string) $e('jam_tutup'), 0, 5) }}" class="form-control @error('jam_tutup') is-invalid @enderror">@error('jam_tutup')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-3"><label class="form-label">Latitude</label><input name="latitude" value="{{ $e('latitude') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Longitude</label><input name="longitude" value="{{ $e('longitude') }}" class="form-control"></div>
            </div>
            <div class="form-check mb-3"><input type="checkbox" class="form-check-input" id="v" name="is_verified" value="1" @checked(old('is_verified', $safezone->is_verified))><label for="v" class="form-check-label">Terverifikasi (boleh dipakai untuk serah terima)</label></div>
            <button class="btn btn-primary">Simpan</button> <a href="{{ route('admin.safezone.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div></form>
    </div>
@endsection

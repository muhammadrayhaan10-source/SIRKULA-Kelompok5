@extends('layouts.app')
@section('title', $listing->exists ? 'Edit Listing' : 'Pasang Listing Baru')
@section('content')
    @php
        use App\Support\Fmt;
        $tipe = old('tipe_layanan', $listing->tipe_layanan);
        $edit = $listing->exists;
    @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => $edit ? 'Edit Listing' : 'Pasang Listing Baru', 'sub' => 'Isi data barang sesuai kondisi sebenarnya agar pembeli percaya.'])
        <form action="{{ $edit ? route('listing.update', $listing->listing_id) : route('listing.store') }}" method="POST" enctype="multipart/form-data" class="card"><div class="card-body">
            @csrf @if ($edit) @method('PUT') @endif
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Mode transaksi</label>
                    <div class="btn-group w-100" role="group">
                        @foreach (['PRELOVED', 'SEWA', 'TUKAR_TAMBAH'] as $t)
                            <input type="radio" class="btn-check" name="tipe_layanan" id="t{{ $t }}" value="{{ $t }}" @checked($tipe === $t) @disabled($edit) onchange="ubahTipe(this.value)">
                            <label class="btn btn-outline-primary" for="t{{ $t }}">{{ Fmt::tipe($t) }}</label>
                        @endforeach
                    </div>
                </div>
                <div class="col-12 col-md-8"><label class="form-label">Judul & seri barang</label><input name="judul" value="{{ old('judul', $listing->judul) }}" class="form-control" required></div>
                <div class="col-12 col-md-4"><label class="form-label">Merek</label><input name="merek" value="{{ old('merek', $listing->merek) }}" class="form-control"></div>
                <div class="col-12 col-md-4"><label class="form-label">Kategori sirkular</label>
                    <select name="category_id" class="form-select" required>@foreach ($kategori as $k)<option value="{{ $k->category_id }}" @selected(old('category_id', $listing->category_id) == $k->category_id)>{{ $k->nama_kategori }}</option>@endforeach</select></div>
                <div class="col-6 col-md-4"><label class="form-label">Kondisi</label>
                    <select name="kondisi" class="form-select">@foreach (['SEPERTI_BARU', 'BAIK', 'CUKUP', 'PERLU_PERBAIKAN'] as $k)<option value="{{ $k }}" @selected(old('kondisi', $listing->kondisi) === $k)>{{ Fmt::label($k) }}</option>@endforeach</select></div>
                <div class="col-6 col-md-4"><label class="form-label">Stok / unit</label><input type="number" name="stok" min="1" value="{{ old('stok', $listing->stok ?? 1) }}" class="form-control" required></div>

                <div class="col-12 col-md-4 f-harga"><label class="form-label">Harga produk (Rp)</label><input type="number" name="harga" min="1000" value="{{ old('harga', $listing->harga ?: '') }}" class="form-control"></div>
                <div class="col-12 col-md-4 f-sewa"><label class="form-label">Tarif sewa / hari (Rp)</label><input type="number" name="harga_sewa_per_hari" min="1000" value="{{ old('harga_sewa_per_hari', $listing->harga_sewa_per_hari) }}" class="form-control"></div>
                <div class="col-6 col-md-4 f-sewa"><label class="form-label">Deposit (Rp)</label><input type="number" name="deposit_sewa" min="0" value="{{ old('deposit_sewa', $listing->deposit_sewa) }}" class="form-control"></div>
                <div class="col-6 col-md-2 f-sewa"><label class="form-label">Min. hari</label><input type="number" name="min_durasi_hari" min="1" value="{{ old('min_durasi_hari', $listing->min_durasi_hari) }}" class="form-control"></div>
                <div class="col-6 col-md-2 f-sewa"><label class="form-label">Maks. hari</label><input type="number" name="max_durasi_hari" min="1" value="{{ old('max_durasi_hari', $listing->max_durasi_hari) }}" class="form-control"></div>
                <div class="col-12 f-preloved"><div class="form-check"><input type="checkbox" class="form-check-input" name="terima_tukar_tambah" value="1" id="ttt" @checked(old('terima_tukar_tambah', $listing->terima_tukar_tambah))><label for="ttt" class="form-check-label">Terima tukar tambah untuk barang ini</label></div></div>

                <div class="col-12 col-md-6"><label class="form-label">SafeZone serah terima</label>
                    <select name="safezone_id" class="form-select"><option value="">— pilih saat pesanan diterima —</option>@foreach ($safezones as $z)<option value="{{ $z->safezone_id }}" @selected(old('safezone_id', $listing->safezone_id) == $z->safezone_id)>{{ $z->nama_lokasi }}</option>@endforeach</select></div>
                <div class="col-12 col-md-6"><label class="form-label">Setelah disimpan</label>
                    <select name="aksi_simpan" class="form-select"><option value="AJUKAN" @selected(old('aksi_simpan') === 'AJUKAN')>Ajukan ke admin untuk ditinjau</option><option value="DRAFT" @selected(old('aksi_simpan', 'DRAFT') === 'DRAFT')>Simpan sebagai draft</option></select>
                    <div class="text-small text-muted mt-1">Listing tayang di katalog setelah disetujui admin. Status saat ini: {{ $edit ? $listing->status : 'baru' }}</div></div>
                <div class="col-12"><label class="form-label">Kelengkapan & catatan khusus</label><textarea name="deskripsi" rows="3" class="form-control">{{ old('deskripsi', $listing->deskripsi) }}</textarea></div>
                <div class="col-12"><label class="form-label">Spesifikasi (satu baris satu item, format <code>Nama: nilai</code>)</label><textarea name="spesifikasi_teks" rows="3" class="form-control" placeholder="Battery Health: 89%&#10;Kelengkapan: Fullset">{{ old('spesifikasi_teks', $spesifikasiTeks) }}</textarea></div>
                <div class="col-12"><label class="form-label">Foto barang asli (maks. 5, jpg/png/webp)</label><input type="file" name="foto[]" multiple accept="image/*" class="form-control">
                    @if ($gambar->count())<div class="d-flex gap-2 mt-2">@foreach ($gambar as $g)<img src="{{ Fmt::gambar($g->url_gambar) }}" style="width: 64px; height: 64px; object-fit: cover;" class="rounded" alt="">@endforeach</div>@endif</div>
            </div>
            <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Simpan Listing</button><a href="{{ route('listing.index', ['tab' => $tipe]) }}" class="btn btn-outline-secondary">Batal</a></div>
        </div></form>
    </div>
@endsection
@push('scripts')
<script>
    function ubahTipe(t) {
        document.querySelectorAll('.f-sewa').forEach(e => e.style.display = t === 'SEWA' ? '' : 'none');
        document.querySelectorAll('.f-harga').forEach(e => e.style.display = t === 'SEWA' ? 'none' : '');
        document.querySelectorAll('.f-preloved').forEach(e => e.style.display = t === 'PRELOVED' ? '' : 'none');
    }
    ubahTipe(@json($tipe));
</script>
@endpush

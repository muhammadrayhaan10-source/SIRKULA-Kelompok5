@extends('layouts.app')
@section('title', 'Voucher')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Voucher Promo'])
        <div class="row g-4">
            <div class="col-12 col-lg-4"><form action="{{ route('admin.voucher.store') }}" method="POST" class="card"><div class="card-body">@csrf
                <h6>Tambah Voucher</h6>
                <input name="kode" class="form-control mb-2" placeholder="KODE" required>
                <input name="deskripsi" class="form-control mb-2" placeholder="Deskripsi">
                <div class="row g-2 mb-2"><div class="col"><select name="tipe_diskon" class="form-select"><option>PERSEN</option><option>NOMINAL</option></select></div><div class="col"><input type="number" name="nilai_diskon" class="form-control" placeholder="Nilai" required></div></div>
                <input type="number" name="maks_diskon" class="form-control mb-2" placeholder="Maks. diskon (opsional)">
                <input type="number" name="min_belanja" class="form-control mb-2" placeholder="Min. belanja" value="0" required>
                <select name="berlaku_untuk" class="form-select mb-2">@foreach (['SEMUA', 'PRELOVED', 'TUKAR_TAMBAH', 'SEWA'] as $b)<option>{{ $b }}</option>@endforeach</select>
                <input type="number" name="kuota" class="form-control mb-2" placeholder="Kuota" value="100" required>
                <label class="text-small">Mulai</label><input type="datetime-local" name="mulai_berlaku" class="form-control mb-2" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                <label class="text-small">Berakhir</label><input type="datetime-local" name="akhir_berlaku" class="form-control mb-2" value="{{ now()->addMonth()->format('Y-m-d\TH:i') }}" required>
                <button class="btn btn-primary w-100">Simpan</button></div></form></div>
            <div class="col-12 col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Kode</th><th>Diskon</th><th>Berlaku</th><th>Terpakai</th><th>Status</th><th></th></tr></thead><tbody>
                @foreach ($voucher as $v)
                    <tr><td><strong>{{ $v->kode }}</strong><div class="text-small text-muted">{{ $v->deskripsi }}</div></td>
                        <td>{{ $v->tipe_diskon === 'PERSEN' ? $v->nilai_diskon + 0 . '%' : Fmt::rp($v->nilai_diskon) }}@if ($v->maks_diskon)<div class="text-small text-muted">maks {{ Fmt::rp($v->maks_diskon) }}</div>@endif<div class="text-small text-muted">min {{ Fmt::rp($v->min_belanja) }}</div></td>
                        <td>{{ Fmt::label($v->berlaku_untuk) }}<div class="text-small text-muted">s/d {{ Fmt::tgl($v->akhir_berlaku) }}</div></td><td>{{ $v->terpakai }}/{{ $v->kuota }}</td>
                        <td>{!! $v->is_aktif ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' !!}</td>
                        <td class="d-flex gap-1"><form action="{{ route('admin.voucher.update', $v->voucher_id) }}" method="POST">@csrf @method('PUT')<input type="hidden" name="toggle" value="1"><button class="btn btn-sm btn-outline-primary">{{ $v->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                            <form action="{{ route('admin.voucher.destroy', $v->voucher_id) }}" method="POST" onsubmit="return confirm('Hapus voucher?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
                @endforeach
            </tbody></table></div></div></div>
        </div>
    </div>
@endsection

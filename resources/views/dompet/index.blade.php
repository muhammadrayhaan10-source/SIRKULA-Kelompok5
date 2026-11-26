@extends('layouts.app')
@section('title', 'Dompet SirkulaPay')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Dompet SirkulaPay', 'sub' => 'Saldo pendapatan, refund, dan penarikan ke e-wallet.'])
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="card mb-4"><div class="card-body">
                    <div class="text-muted">Saldo tersedia</div>
                    <div class="display-6 fw-bold text-primary mb-3">{{ Fmt::rp($saldo) }}</div>
                    <form action="{{ route('dompet.tarik') }}" method="POST">
                        @csrf
                        <label class="form-label">Tarik ke e-wallet</label>
                        <select name="ewallet_id" class="form-select mb-2" required>
                            <option value="">Pilih rekening</option>
                            @foreach ($rekening as $r)<option value="{{ $r->ewallet_id }}">{{ $r->provider }} · {{ $r->nomor_ewallet }}</option>@endforeach
                        </select>
                        <input type="number" name="jumlah" min="10000" class="form-control mb-1" placeholder="Jumlah (min. Rp10.000)" required>
                        <div class="text-small text-muted mb-2">Biaya admin {{ Fmt::rp($biayaTarik) }} dipotong dari saldo.</div>
                        <button class="btn btn-primary w-100" @disabled($rekening->isEmpty())>Ajukan Penarikan</button>
                    </form>
                </div></div>

                <div class="card"><div class="card-body">
                    <h6>Rekening E-Wallet</h6>
                    @foreach ($rekening as $r)
                        <div class="d-flex justify-content-between border-bottom py-1 text-small">
                            <span>{{ $r->provider }} · {{ $r->nomor_ewallet }}<br><span class="text-muted">{{ $r->atas_nama }}</span></span>
                            <form action="{{ route('rekening.destroy', $r->ewallet_id) }}" method="POST">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger">Hapus</button></form>
                        </div>
                    @endforeach
                    <form action="{{ route('rekening.store') }}" method="POST" class="mt-3">
                        @csrf
                        <select name="provider" class="form-select mb-2">@foreach (['GOPAY', 'OVO', 'DANA', 'SHOPEEPAY', 'LINKAJA'] as $p)<option>{{ $p }}</option>@endforeach</select>
                        <input name="nomor_ewallet" class="form-control mb-2" placeholder="Nomor e-wallet" required>
                        <input name="atas_nama" class="form-control mb-2" placeholder="Atas nama" required>
                        <button class="btn btn-outline-primary w-100">Tambah Rekening</button>
                    </form>
                </div></div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card mb-4"><div class="card-body">
                    <h6>Riwayat Penarikan</h6>
                    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                        <thead><tr><th>#</th><th>Tujuan</th><th class="text-end">Jumlah</th><th>Status</th><th>Diminta</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($penarikan as $w)
                            <tr><td>{{ $w->withdraw_id }}</td><td>{{ $w->provider }} {{ $w->nomor_ewallet }}</td><td class="text-end">{{ Fmt::rp($w->jumlah) }}</td><td>{!! Fmt::badge($w->status) !!}</td><td>{{ Fmt::tglJam($w->diminta_at) }}</td>
                                <td>@if ($w->status === 'DIPROSES')<form action="{{ route('dompet.tarik.batal', $w->withdraw_id) }}" method="POST">@csrf<button class="btn btn-sm btn-outline-danger">Batalkan</button></form>@endif</td></tr>
                        @empty
                            <tr><td colspan="6" class="text-center text-muted">Belum ada penarikan.</td></tr>
                        @endforelse
                        </tbody></table></div>
                </div></div>
                <div class="card"><div class="card-body">
                    <h6>Mutasi Saldo</h6>
                    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Waktu</th><th>Jenis</th><th>Keterangan</th><th class="text-end">Jumlah</th><th class="text-end">Saldo</th></tr></thead>
                        <tbody>
                        @forelse ($mutasi as $m)
                            <tr><td>{{ Fmt::tglJam($m->created_at) }}</td><td>{!! Fmt::badge($m->tipe) !!}</td><td>{{ $m->keterangan }}</td>
                                <td class="text-end {{ $m->arah === 'MASUK' ? 'text-success' : 'text-danger' }}">{{ $m->arah === 'MASUK' ? '+' : '−' }} {{ Fmt::rp($m->jumlah) }}</td><td class="text-end">{{ Fmt::rp($m->saldo_sesudah) }}</td></tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Belum ada mutasi.</td></tr>
                        @endforelse
                        </tbody></table></div>
                    {{ $mutasi->links() }}
                </div></div>
            </div>
        </div>
    </div>
@endsection

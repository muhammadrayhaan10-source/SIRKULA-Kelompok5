@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Keranjang', 'sub' => 'Checkout dilakukan per layanan; satu pesanan dibuat untuk setiap penjual.'])

        <ul class="nav tab-sirkula mb-4 gap-1">
            @foreach (['PRELOVED' => 'Preloved', 'SEWA' => 'Sewa Barang', 'TUKAR_TAMBAH' => 'Tukar Tambah'] as $k => $n)
                <li class="nav-item"><a class="nav-link {{ $tab === $k ? 'active' : '' }}" href="{{ route('keranjang.index', ['tab' => $k]) }}">{{ $n }} @if ($jumlahPerTab->get($k))<span class="badge bg-light text-dark">{{ $jumlahPerTab->get($k) }}</span>@endif</a></li>
            @endforeach
        </ul>

        @if ($item->isEmpty())
            <div class="card"><div class="card-body text-center py-5 text-muted">Keranjang {{ Fmt::tipe($tab) }} masih kosong. <a href="{{ route('katalog.index', ['tipe' => $tab]) }}">Cari barang</a></div></div>
        @else
            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    @foreach ($item->groupBy('seller_id') as $sid => $rows)
                        <div class="card mb-3">
                            <div class="card-header bg-transparent"><strong>{{ $rows->first()->nama_penjual }}</strong> <span class="badge bg-success">Verifikasi</span></div>
                            <div class="card-body">
                                @foreach ($rows as $r)
                                    <div class="d-flex gap-3 border-bottom py-2 align-items-center">
                                        <img src="{{ Fmt::gambar($r->gambar_utama) }}" style="width: 72px; height: 72px; object-fit: cover;" class="rounded" alt="">
                                        <div class="flex-grow-1">
                                            <a href="{{ route('katalog.show', $r->listing_id) }}" class="heading">{{ $r->judul }}</a>
                                            @if ($r->tipe_layanan === 'SEWA')
                                                <div class="text-small text-muted">{{ Fmt::tgl($r->tgl_sewa_mulai) }} – {{ Fmt::tgl($r->tgl_sewa_selesai) }} · {{ $r->durasi_hari }} hari × {{ Fmt::rp($r->harga_sewa_per_hari) }} · deposit {{ Fmt::rp($r->deposit_item) }}</div>
                                            @elseif ($r->offer_id)
                                                <div class="text-small text-muted">Tukar dengan <strong>{{ $r->nama_barang_tukar }}</strong> (dihargai {{ Fmt::rp($r->estimasi_nilai) }})</div>
                                            @else
                                                <div class="text-small text-muted">{{ $r->jumlah }} × {{ Fmt::rp($r->harga) }}</div>
                                            @endif
                                            @if ($r->status_listing !== 'AKTIF')<span class="badge bg-danger">Tidak tersedia</span>@endif
                                        </div>
                                        <div class="fw-bold">{{ Fmt::rp($r->subtotal_item) }}</div>
                                        <form action="{{ route('keranjang.destroy', $r->cart_item_id) }}" method="POST">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="col-12 col-lg-4">
                    <div class="card mb-3"><div class="card-body">
                        <h6>Voucher Promo</h6>
                        <form method="GET" class="input-group mb-2">
                            <input type="hidden" name="tab" value="{{ $tab }}">
                            <input name="voucher" value="{{ $kode }}" class="form-control" placeholder="NAMA VOUCHER">
                            <button class="btn btn-outline-primary">Pasang</button>
                        </form>
                        @if ($voucherPesan)<div class="text-small {{ str_contains($voucherPesan, 'berhasil') ? 'text-success' : 'text-danger' }}">{{ $voucherPesan }}</div>@endif
                        @if ($voucherTersedia->count())
                            <div class="text-small text-muted mt-2">Tersedia: @foreach ($voucherTersedia as $v)<a href="{{ route('keranjang.index', ['tab' => $tab, 'voucher' => $v->kode]) }}" class="badge bg-light text-primary">{{ $v->kode }}</a> @endforeach</div>
                        @endif
                    </div></div>

                    <div class="card"><div class="card-body">
                        <h6>Rincian Pembayaran</h6>
                        @foreach ($ringkas as $r)
                            <div class="border-bottom pb-2 mb-2 text-small">
                                <div class="fw-bold">{{ $r['penjual'] }}</div>
                                <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ Fmt::rp($r['subtotal']) }}</span></div>
                                @if ($r['potongan'] > 0)<div class="d-flex justify-content-between text-success"><span>Potongan tukar tambah</span><span>− {{ Fmt::rp($r['potongan']) }}</span></div>@endif
                                @if ($r['diskon'] > 0)<div class="d-flex justify-content-between text-success"><span>Diskon voucher</span><span>− {{ Fmt::rp($r['diskon']) }}</span></div>@endif
                                @if ($r['deposit'] > 0)<div class="d-flex justify-content-between"><span>Deposit sewa (dikembalikan)</span><span>{{ Fmt::rp($r['deposit']) }}</span></div>@endif
                                <div class="d-flex justify-content-between"><span>Biaya layanan & asuransi</span><span>{{ Fmt::rp($r['biaya']) }}</span></div>
                                <div class="d-flex justify-content-between fw-bold"><span>Total pesanan</span><span>{{ Fmt::rp($r['total']) }}</span></div>
                            </div>
                        @endforeach
                        <div class="d-flex justify-content-between fs-5 fw-bold mb-3"><span>Total</span><span class="text-primary">{{ Fmt::rp($totalBayar) }}</span></div>
                        <form action="{{ route('keranjang.checkout') }}" method="POST">
                            @csrf
                            <input type="hidden" name="tipe" value="{{ $tab }}">
                            <input type="hidden" name="voucher" value="{{ $kode }}">
                            <label class="form-label text-small">SafeZone serah terima (opsional)</label>
                            <select name="safezone_id" class="form-select mb-3">
                                <option value="">Ikuti SafeZone penjual</option>
                                @foreach ($safezones as $z)<option value="{{ $z->safezone_id }}">{{ $z->nama_lokasi }}</option>@endforeach
                            </select>
                            <button class="btn btn-primary w-100">Checkout Sekarang</button>
                        </form>
                    </div></div>
                </div>
            </div>
        @endif
    </div>
@endsection

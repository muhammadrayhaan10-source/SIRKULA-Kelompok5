@extends('layouts.app')
@section('title', 'Pembayaran')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Metode Pembayaran', 'sub' => 'Pesanan ' . $order->kode_order . ' · ' . $order->items->first()?->listing->judul])

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                @if ($order->status !== 'MENUNGGU_PEMBAYARAN')
                    <div class="alert alert-info">Pesanan ini tidak sedang menunggu pembayaran. <a href="{{ route('pesanan.show', $order->order_id) }}">Lihat detail</a></div>
                @elseif ($aktif)
                    <div class="card"><div class="card-body">
                        <div class="d-flex justify-content-between mb-2"><span class="badge bg-warning">Menunggu Pembayaran</span><span class="text-small text-muted">Berlaku sampai {{ Fmt::tglJam($aktif->kedaluwarsa_at) }}</span></div>
                        <div class="text-muted">Total tagihan</div>
                        <div class="display-6 text-primary fw-bold mb-3">{{ Fmt::rp($aktif->jumlah) }}</div>
                        @if ($aktif->metode === 'VIRTUAL_ACCOUNT')
                            <div class="text-muted">Nomor Virtual Account {{ $aktif->bank }}</div>
                            <div class="va-number mb-3">{{ trim(chunk_split($aktif->nomor_va, 4, ' ')) }}</div>
                        @else
                            <div class="text-muted">Pindai kode QRIS (NMID SIRKULA VERIFIED)</div>
                            <div class="border rounded p-3 mb-3 text-center text-small" style="word-break: break-all;"><div class="fs-1">▦</div>{{ $aktif->qr_payload }}</div>
                        @endif
                        <div class="escrow-note p-2 text-small mb-3"><strong>100% Proteksi Dana SirkulaPay Escrow.</strong> Uang ditahan di rekening penampung bersama dan baru diteruskan ke penjual setelah barang lolos pengecekan di SafeZone.</div>
                        <form action="{{ route('pembayaran.simulasi', $aktif->payment_id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100">Simulasikan Pembayaran Berhasil (demo)</button>
                            <div class="text-small text-muted mt-1">Di produksi, status ini diubah otomatis oleh notifikasi bank / payment gateway.</div>
                        </form>
                    </div></div>
                @else
                    <div class="card"><div class="card-body">
                        <form action="{{ route('pesanan.bayar.store', $order->order_id) }}" method="POST">
                            @csrf
                            <h6>Transfer Virtual Account</h6>
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                @foreach (['BCA', 'MANDIRI', 'BNI', 'BRI', 'PERMATA'] as $b)
                                    <label class="btn btn-outline-primary mb-0"><input type="radio" name="metode_bank" value="{{ $b }}" class="d-none" onchange="document.getElementById('metode').value='VIRTUAL_ACCOUNT'; document.getElementById('bank').value='{{ $b }}'; document.getElementById('lanjut').disabled=false"> {{ $b }}</label>
                                @endforeach
                            </div>
                            <h6>QRIS</h6>
                            <label class="btn btn-outline-primary mb-3"><input type="radio" name="metode_bank" value="QRIS" class="d-none" onchange="document.getElementById('metode').value='QRIS'; document.getElementById('bank').value=''; document.getElementById('lanjut').disabled=false"> QRIS Instan</label>
                            <input type="hidden" name="metode" id="metode"><input type="hidden" name="bank" id="bank">
                            <button id="lanjut" class="btn btn-primary w-100" disabled>Buat Tagihan</button>
                        </form>
                    </div></div>
                @endif
            </div>
            <div class="col-12 col-lg-5">
                <div class="card"><div class="card-body text-small">
                    <h6>Rincian Pembayaran</h6>
                    <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ Fmt::rp($order->subtotal) }}</span></div>
                    @if ($order->potongan_tukar_tambah > 0)<div class="d-flex justify-content-between text-success"><span>Potongan tukar tambah</span><span>− {{ Fmt::rp($order->potongan_tukar_tambah) }}</span></div>@endif
                    @if ($order->diskon_voucher > 0)<div class="d-flex justify-content-between text-success"><span>Diskon voucher</span><span>− {{ Fmt::rp($order->diskon_voucher) }}</span></div>@endif
                    @if ($order->total_deposit > 0)<div class="d-flex justify-content-between"><span>Deposit sewa</span><span>{{ Fmt::rp($order->total_deposit) }}</span></div>@endif
                    <div class="d-flex justify-content-between"><span>Biaya layanan & asuransi</span><span>{{ Fmt::rp($order->biaya_layanan) }}</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-6 border-top pt-2 mt-2"><span>Total</span><span>{{ Fmt::rp($order->total_bayar) }}</span></div>
                </div></div>
            </div>
        </div>
    </div>
@endsection

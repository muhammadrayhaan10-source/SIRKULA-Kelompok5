@extends('layouts.app')
@section('title', $order->kode_order)
@section('content')
    @php
        use App\Support\Fmt;
        $pembeli = $sebagai === 'pembeli';
        $alur = ['MENUNGGU_PEMBAYARAN' => 'Menunggu pembayaran', 'DIBAYAR' => 'Dibayar (dana di escrow)', 'MENUNGGU_SERAH_TERIMA' => 'Serah terima di SafeZone', 'DIPERIKSA' => 'Pengecekan barang', 'BERJALAN' => 'Masa sewa berjalan', 'SELESAI' => 'Selesai'];
        if ($tipe !== 'SEWA') unset($alur['BERJALAN']);
        $urutan = array_keys($alur);
        $idx = array_search($order->status, $urutan, true);
        $h = $order->handover;
        $bayarAktif = $order->payments->where('status', 'PENDING')->sortByDesc('payment_id')->first();
    @endphp
    <div class="container">
        @include('layouts.partials.page-title', [
            'title' => 'Pesanan ' . $order->kode_order,
            'sub' => Fmt::tipe($tipe) . ' · Anda sebagai ' . $sebagai . ' · dibuat ' . Fmt::tglJam($order->created_at),
            'action' => '<a href="' . route('pesanan.index', ['peran' => $pembeli ? 'beli' : 'jual']) . '" class="btn btn-outline-secondary">&larr; Riwayat</a>',
        ])

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <div class="card mb-4"><div class="card-body">
                    <h5 class="mb-3">Status {!! Fmt::badge($order->status) !!}</h5>
                    @if ($idx !== false)
                        @foreach ($alur as $k => $n)
                            @php $i = array_search($k, $urutan, true); @endphp
                            <div class="status-step {{ $i < $idx || $order->status === 'SELESAI' ? 'done' : ($i === $idx ? 'now' : '') }}"><span class="dot"></span><span>{{ $n }}</span></div>
                        @endforeach
                    @else
                        <div class="text-muted">{{ $order->catatan ?: 'Pesanan ' . Fmt::label($order->status) }}</div>
                    @endif
                    @if ($order->catatan && $idx !== false)<div class="text-small text-muted mt-2">Catatan: {{ $order->catatan }}</div>@endif
                </div></div>

                <div class="card mb-4"><div class="card-body">
                    <h5 class="mb-3">Barang</h5>
                    @foreach ($order->items as $it)
                        <div class="d-flex gap-3 border-bottom py-2">
                            <div class="flex-grow-1">
                                <a href="{{ route('katalog.show', $it->listing_id) }}" class="heading">{{ $it->listing->judul }}</a>
                                @if ($it->tipe_layanan === 'SEWA')
                                    <div class="text-small text-muted">{{ Fmt::tgl($it->tgl_sewa_mulai) }} – {{ Fmt::tgl($it->tgl_sewa_selesai) }} ({{ $it->durasi_hari }} hari × {{ $it->jumlah }} unit) · deposit {{ Fmt::rp($it->deposit) }}</div>
                                    @if ($it->rentalReturn)
                                        <div class="text-small">Pengembalian: {!! Fmt::badge($it->rentalReturn->status) !!} jatuh tempo {{ Fmt::tgl($it->rentalReturn->jatuh_tempo) }}
                                            @if ($it->rentalReturn->dikembalikan_at) · denda/potongan {{ Fmt::rp($it->rentalReturn->denda) }} · deposit kembali {{ Fmt::rp($it->rentalReturn->deposit_dikembalikan) }} @endif</div>
                                    @endif
                                @elseif ($it->offer)
                                    <div class="text-small text-muted">Tukar dengan {{ $it->offer->nama_barang_tukar }} ({{ Fmt::rp($it->offer->estimasi_nilai) }})</div>
                                @else
                                    <div class="text-small text-muted">{{ $it->jumlah }} × {{ Fmt::rp($it->harga_satuan) }}</div>
                                @endif
                            </div>
                            <div class="fw-bold">{{ Fmt::rp($it->subtotal) }}</div>
                        </div>
                    @endforeach
                    <div class="mt-3 text-small">
                        @php $row = fn ($l, $v, $c = '') => '<div class="d-flex justify-content-between ' . $c . '"><span>' . $l . '</span><span>' . $v . '</span></div>'; @endphp
                        {!! $row('Subtotal', Fmt::rp($order->subtotal)) !!}
                        @if ($order->potongan_tukar_tambah > 0){!! $row('Potongan tukar tambah', '− ' . Fmt::rp($order->potongan_tukar_tambah), 'text-success') !!}@endif
                        @if ($order->diskon_voucher > 0){!! $row('Diskon voucher', '− ' . Fmt::rp($order->diskon_voucher), 'text-success') !!}@endif
                        @if ($order->total_deposit > 0){!! $row('Deposit sewa', Fmt::rp($order->total_deposit)) !!}@endif
                        {!! $row('Biaya layanan & asuransi', Fmt::rp($order->biaya_layanan)) !!}
                        {!! $row('Total bayar', Fmt::rp($order->total_bayar), 'fw-bold fs-6 border-top pt-2 mt-2') !!}
                        @if (!$pembeli){!! $row('Pendapatan Anda (setelah lolos cek)', Fmt::rp($order->subtotal - $order->potongan_tukar_tambah), 'text-primary fw-bold') !!}@endif
                    </div>
                </div></div>
            </div>

            <div class="col-12 col-lg-5">
                {{-- Tindakan sesuai status & peran --}}
                <div class="card mb-4"><div class="card-body">
                    <h5 class="mb-3">Tindakan</h5>

                    @if ($order->status === 'MENUNGGU_PEMBAYARAN' && $pembeli)
                        <a href="{{ route('pesanan.bayar', $order->order_id) }}" class="btn btn-primary w-100 mb-2">Bayar Sekarang ({{ Fmt::rp($order->total_bayar) }})</a>
                    @endif

                    @if ($order->status === 'DIBAYAR' && !$pembeli)
                        <form action="{{ route('pesanan.respon', $order->order_id) }}" method="POST" class="mb-3">
                            @csrf
                            <input type="hidden" name="terima" value="1">
                            <label class="form-label text-small">SafeZone serah terima</label>
                            <select name="safezone_id" class="form-select mb-2" required>
                                @foreach ($safezones as $z)<option value="{{ $z->safezone_id }}" @selected((int) $order->safezone_id === (int) $z->safezone_id)>{{ $z->nama_lokasi }} ({{ Fmt::label($z->jenis) }})</option>@endforeach
                            </select>
                            <label class="form-label text-small">Jadwal</label>
                            <input type="datetime-local" name="jadwal" class="form-control mb-2" min="{{ now()->addMinutes(5)->format('Y-m-d\TH:i') }}" required>
                            <button class="btn btn-primary w-100">Terima Permintaan</button>
                        </form>
                        <form action="{{ route('pesanan.respon', $order->order_id) }}" method="POST" onsubmit="return confirm('Tolak pesanan? Dana dikembalikan ke pembeli.')">
                            @csrf<input type="hidden" name="terima" value="0">
                            <input name="alasan" class="form-control mb-2" placeholder="Alasan penolakan (opsional)">
                            <button class="btn btn-outline-danger w-100">Tolak</button>
                        </form>
                    @endif

                    @if (in_array($order->status, ['MENUNGGU_PEMBAYARAN', 'DIBAYAR'], true) && $pembeli)
                        <form action="{{ route('pesanan.batal', $order->order_id) }}" method="POST" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf<button class="btn btn-outline-danger w-100">Batalkan Pesanan</button></form>
                    @endif

                    @if ($order->status === 'MENUNGGU_SERAH_TERIMA' && $h)
                        <div class="escrow-note p-2 mb-3 text-small">
                            <strong>{{ $h->safezone->nama_lokasi }}</strong> ({{ Fmt::label($h->safezone->jenis) }})<br>{{ $h->safezone->alamat }}<br>Jadwal: <strong>{{ Fmt::tglJam($h->jadwal) }}</strong>
                        </div>
                        <div class="text-small mb-2">Pembeli {!! $h->dikonfirmasi_pembeli ? '✅ hadir' : '⏳ belum' !!} · Penjual {!! $h->dikonfirmasi_penjual ? '✅ hadir' : '⏳ belum' !!}</div>
                        @if (($pembeli && !$h->dikonfirmasi_pembeli) || (!$pembeli && !$h->dikonfirmasi_penjual))
                            <form action="{{ route('pesanan.serah', $order->order_id) }}" method="POST">@csrf<button class="btn btn-primary w-100">Konfirmasi Saya Sudah di SafeZone</button></form>
                        @else
                            <div class="alert alert-info mb-0">Menunggu konfirmasi pihak lain.</div>
                        @endif
                    @endif

                    @if ($order->status === 'DIPERIKSA' && $pembeli)
                        <p class="text-small">Periksa barang di tempat. Dana baru dilepas ke penjual setelah Anda menyatakan <strong>lolos</strong>.</p>
                        <form action="{{ route('pesanan.cek', $order->order_id) }}" method="POST" class="mb-2">@csrf<input type="hidden" name="hasil" value="LOLOS"><input name="catatan" class="form-control mb-2" placeholder="Catatan (opsional)"><button class="btn btn-primary w-100">Barang Lolos Pengecekan</button></form>
                        <form action="{{ route('pesanan.cek', $order->order_id) }}" method="POST" onsubmit="return confirm('Tandai barang tidak lolos? Tiket bantuan akan dibuat otomatis.')">@csrf<input type="hidden" name="hasil" value="TIDAK_LOLOS"><input name="catatan" class="form-control mb-2" placeholder="Alasan wajib diisi jika tidak lolos"><button class="btn btn-outline-danger w-100">Tidak Lolos</button></form>
                    @elseif ($order->status === 'DIPERIKSA')
                        <div class="alert alert-info mb-0">Pembeli sedang memeriksa barang.</div>
                    @endif

                    @if ($order->status === 'BERJALAN' && !$pembeli)
                        <form action="{{ route('pesanan.kembali', $order->order_id) }}" method="POST">
                            @csrf
                            <p class="text-small">Barang sudah kembali? Konfirmasi kondisinya. Denda terlambat & potongan kondisi dihitung otomatis dari deposit.</p>
                            <select name="kondisi" class="form-select mb-2">@foreach (['BAIK', 'RUSAK_RINGAN', 'RUSAK_BERAT', 'HILANG'] as $k)<option value="{{ $k }}">{{ Fmt::label($k) }}</option>@endforeach</select>
                            <input name="catatan" class="form-control mb-2" placeholder="Catatan pengembalian">
                            <button class="btn btn-primary w-100">Konfirmasi Barang Dikembalikan</button>
                        </form>
                    @elseif ($order->status === 'BERJALAN')
                        <div class="alert alert-info mb-0">Kembalikan barang sebelum jatuh tempo. Keterlambatan dikenai denda dari deposit.</div>
                    @endif

                    @if ($order->status === 'SELESAI' && !$sudahUlas)
                        <form action="{{ route('pesanan.ulasan', $order->order_id) }}" method="POST">
                            @csrf
                            <label class="form-label">Beri ulasan untuk {{ $pembeli ? $order->seller->nama : $order->buyer->nama }}</label>
                            <select name="rating" class="form-select mb-2">@for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ str_repeat('★', $i) }}</option>@endfor</select>
                            <textarea name="komentar" rows="2" class="form-control mb-2" placeholder="Ceritakan pengalamanmu"></textarea>
                            <button class="btn btn-primary w-100">Kirim Ulasan</button>
                        </form>
                    @elseif ($order->status === 'SELESAI')
                        <div class="alert alert-success mb-0">Transaksi selesai &amp; ulasan sudah dikirim.</div>
                    @endif

                    @if ($order->status === 'SENGKETA')
                        <div class="alert alert-danger mb-2">Pesanan dalam sengketa. Dana tetap ditahan sampai CS menyelesaikan kasus.</div>
                    @endif
                    @if (in_array($order->status, ['DIBATALKAN', 'SELESAI'], true) === false || $order->status === 'SENGKETA')
                        <a href="{{ route('tiket.index') }}" class="btn btn-sm btn-outline-secondary mt-2">Butuh bantuan? Buat tiket</a>
                    @endif
                </div></div>

                <div class="card mb-4"><div class="card-body text-small">
                    <h6>Info Transaksi</h6>
                    <div>Pembeli: <a href="{{ route('profil.penjual', $order->buyer_id) }}">{{ $order->buyer->nama }}</a></div>
                    <div>Penjual: <a href="{{ route('profil.penjual', $order->seller_id) }}">{{ $order->seller->nama }}</a></div>
                    <div>SafeZone: {{ $order->safezone->nama_lokasi ?? '-' }}</div>
                    <div>Jadwal serah terima: {{ Fmt::tglJam($order->jadwal_serah_terima) }}</div>
                    @if ($order->escrow)<div>Escrow: {!! Fmt::badge($order->escrow->status) !!} ditahan {{ Fmt::rp($order->escrow->jumlah_ditahan) }} + deposit {{ Fmt::rp($order->escrow->deposit_ditahan) }}</div>@endif
                    @foreach ($order->payments as $p)<div>Pembayaran {{ Fmt::label($p->metode) }} {{ $p->bank }}: {!! Fmt::badge($p->status) !!}</div>@endforeach
                </div></div>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.app')
@section('title', 'Ruang Diskusi')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Ruang Diskusi & Chat', 'sub' => 'Negosiasi dan koordinasi langsung dengan pembeli / penjual.'])
        @if ($tiketAktif)
            <h6 class="text-muted">Pesan Tersemat (Resmi)</h6>
            <a href="{{ route('tiket.show', $tiketAktif->ticket_id) }}" class="card mb-4 border-primary"><div class="card-body">
                <strong>Sirkula Care</strong> <span class="badge bg-success">Tiket #{{ $tiketAktif->nomor_tiket }}</span> {!! Fmt::badge($tiketAktif->status) !!}
                <div class="text-small text-muted">{{ $tiketAktif->subjek }}</div>
            </div></a>
        @endif
        <h6 class="text-muted">Percakapan Transaksi</h6>
        @forelse ($percakapan as $c)
            <a href="{{ route('chat.show', $c->conversation_id) }}" class="card mb-2"><div class="card-body">
                <div class="d-flex justify-content-between"><strong>{{ (int) $uid === (int) $c->buyer_id ? $c->nama_penjual : $c->nama_pembeli }}</strong><span class="text-small text-muted">{{ Fmt::tglJam($c->last_message_at) }}</span></div>
                <div class="text-small"><span class="badge bg-light text-dark">{{ $c->judul_listing }}</span> @if ($c->tipe_layanan){!! Fmt::badge('AKTIF', Fmt::tipe($c->tipe_layanan)) !!}@endif</div>
                <div class="text-muted text-truncate">{{ $c->pesan_terakhir_teks ?? 'Belum ada pesan' }}</div>
            </div></a>
        @empty
            <div class="card"><div class="card-body text-center text-muted py-5">Belum ada percakapan. Buka sebuah barang lalu tekan "Chat Penjual".</div></div>
        @endforelse
    </div>
@endsection

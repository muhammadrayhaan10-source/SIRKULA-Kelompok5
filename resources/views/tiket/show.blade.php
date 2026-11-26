@extends('layouts.app')
@section('title', 'Tiket ' . $tiket->nomor_tiket)
@section('content')
    @php use App\Support\Fmt; $tutup = in_array($tiket->status, ['SELESAI', 'DITUTUP']); @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Tiket #' . $tiket->nomor_tiket, 'sub' => $tiket->subjek, 'action' => '<a href="' . route('tiket.index') . '" class="btn btn-outline-secondary">&larr; Semua tiket</a>'])
        <div class="row g-4">
            <div class="col-12 col-lg-8">
                <div class="card mb-3"><div class="card-body">
                    <div class="d-flex justify-content-between"><strong>{{ $tiket->nama_user }}</strong><span class="text-small text-muted">{{ Fmt::tglJam($tiket->created_at) }}</span></div>
                    <p class="mb-0">{{ $tiket->deskripsi }}</p>
                </div></div>
                @foreach ($balasan as $b)
                    <div class="card mb-2 {{ $b->user->isAdmin() ? 'border-primary' : '' }}"><div class="card-body">
                        <div class="d-flex justify-content-between"><strong>{{ $b->user->nama }} @if ($b->user->isAdmin())<span class="badge bg-success">Sirkula Care</span>@endif</strong><span class="text-small text-muted">{{ Fmt::tglJam($b->created_at) }}</span></div>
                        <div>{{ $b->isi }}</div>
                    </div></div>
                @endforeach
                @unless ($tutup)
                    <form action="{{ route('tiket.balas', $tiket->ticket_id) }}" method="POST" class="card mt-3"><div class="card-body">
                        @csrf<textarea name="isi" rows="3" class="form-control mb-2" placeholder="Tulis balasan..." required></textarea><button class="btn btn-primary">Kirim Balasan</button>
                    </div></form>
                @endunless
            </div>
            <div class="col-12 col-lg-4"><div class="card"><div class="card-body text-small">
                <div>Status: {!! Fmt::badge($tiket->status) !!}</div>
                <div>Prioritas: {!! Fmt::badge($tiket->prioritas) !!}</div>
                <div>Kategori: {{ Fmt::label($tiket->kategori) }}</div>
                <div>Pesanan: @if ($tiket->order_id)<a href="{{ route('pesanan.show', $tiket->order_id) }}">{{ $tiket->kode_order }}</a>@else - @endif</div>
                <div>Ditangani: {{ $tiket->nama_cs ?? 'Belum ada' }}</div>
                @if (!$tutup)
                    <form action="{{ route('tiket.status', $tiket->ticket_id) }}" method="POST" class="mt-3 d-flex gap-2">@csrf @method('PATCH')
                        @if ($staf)<button name="status" value="SELESAI" class="btn btn-sm btn-primary">Tandai Selesai</button>@endif
                        <button name="status" value="DITUTUP" class="btn btn-sm btn-outline-secondary">Tutup Tiket</button>
                    </form>
                @endif
            </div></div></div>
        </div>
    </div>
@endsection

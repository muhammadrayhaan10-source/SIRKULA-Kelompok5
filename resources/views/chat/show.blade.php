@extends('layouts.app')
@section('title', 'Chat')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', [
            'title' => $lawan, 'sub' => $conv->judul_listing ?? 'Percakapan',
            'action' => '<a href="' . route('chat.index') . '" class="btn btn-outline-secondary">&larr; Semua chat</a>' . ($conv->listing_id ? ' <a href="' . route('katalog.show', $conv->listing_id) . '" class="btn btn-outline-primary">Lihat Barang</a>' : ''),
        ])
        <div class="card"><div class="card-body" style="min-height: 320px;">
            @forelse ($pesan as $m)
                <div class="d-flex mb-2"><div class="chat-bubble {{ (int) $m->sender_id === (int) $uid ? 'me' : 'them' }}">
                    <div>{{ $m->isi_pesan }}</div>
                    <div class="text-small" style="opacity: .7;">{{ Fmt::tglJam($m->sent_at) }}</div>
                </div></div>
            @empty
                <div class="text-muted text-center py-5">Mulai percakapan dengan menulis pesan.</div>
            @endforelse
        </div>
        <div class="card-footer">
            <form action="{{ route('chat.kirim', $conv->conversation_id) }}" method="POST" class="d-flex gap-2">
                @csrf
                <input name="isi_pesan" class="form-control" placeholder="Ketik pesan..." maxlength="1000" required autofocus>
                <button class="btn btn-primary">Kirim</button>
            </form>
        </div></div>
    </div>
@endsection

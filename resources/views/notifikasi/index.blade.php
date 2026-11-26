@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
    @php use App\Support\Fmt; @endphp
    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Notifikasi', 'action' => '<form action="' . route('notifikasi.baca') . '" method="POST">' . csrf_field() . '<button class="btn btn-outline-primary">Tandai semua dibaca</button></form>'])
        @forelse ($notif as $n)
            <div class="card mb-2 {{ $n->is_dibaca ? '' : 'border-primary' }}"><div class="card-body d-flex justify-content-between gap-3">
                <div><strong>{{ $n->judul }}</strong> <span class="badge bg-light text-dark">{{ Fmt::label($n->tipe) }}</span><div>{{ $n->isi }}</div></div>
                <div class="text-small text-muted text-nowrap">{{ Fmt::tglJam($n->created_at) }}</div>
            </div></div>
        @empty
            <div class="card"><div class="card-body text-center text-muted py-5">Belum ada notifikasi.</div></div>
        @endforelse
        {{ $notif->links() }}
    </div>
@endsection

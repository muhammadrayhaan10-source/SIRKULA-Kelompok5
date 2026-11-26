@extends('layouts.app')
@section('title', $penjual->nama)
@section('content')
    <div class="container">
        @include('layouts.partials.page-title', ['title' => $penjual->nama, 'sub' => $penjual->kota . ' · ★ ' . number_format($penjual->rating_rata, 1) . ' (' . $penjual->jumlah_ulasan . ' ulasan) · ' . $penjual->transaksi_selesai . ' transaksi selesai'])
        <h5>Katalog Penjual ({{ $listing->count() }} barang aktif)</h5>
        <div class="row g-3 mb-4">
            @forelse ($listing as $l)<div class="col-6 col-md-4 col-xl-3">@include('layouts.partials.listing-card', ['l' => $l])</div>
            @empty<div class="col-12 text-muted">Belum ada barang aktif.</div>@endforelse
        </div>
        @include('profil._ulasan', ['rata' => $penjual->rating_rata])
    </div>
@endsection

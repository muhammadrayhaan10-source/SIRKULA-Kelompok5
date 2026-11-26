{{-- Kartu barang katalog. $l = baris view_katalog --}}
@php
    use App\Support\Fmt;
    $warnaTipe = ['PRELOVED' => 'primary', 'TUKAR_TAMBAH' => 'warning', 'SEWA' => 'info'][$l->tipe_layanan] ?? 'secondary';
@endphp
<div class="card h-100 sirkula-card">
    <a href="{{ route('katalog.show', $l->listing_id) }}" class="position-relative d-block">
        <img src="{{ Fmt::gambar($l->gambar_utama) }}" class="card-img-top sirkula-thumb" alt="{{ $l->judul }}" />
        <span class="badge bg-{{ $warnaTipe }} position-absolute top-0 start-0 m-2">{{ Fmt::tipe($l->tipe_layanan) }}</span>
        @if ($l->status !== 'AKTIF')
            <span class="badge bg-dark position-absolute top-0 end-0 m-2">{{ Fmt::label($l->status) }}</span>
        @endif
    </a>
    <div class="card-body pb-2">
        <a href="{{ route('katalog.show', $l->listing_id) }}" class="heading d-block mb-1 text-truncate-2">{{ $l->judul }}</a>
        <div class="text-muted text-small mb-2">{{ $l->nama_kategori }} &middot; {{ Fmt::label($l->kondisi) }}</div>
        <div class="d-flex justify-content-between align-items-center">
            <div class="fw-bold text-primary">
                {{ Fmt::rp($l->harga_tampil) }}@if ($l->tipe_layanan === 'SEWA')<span class="text-muted text-small fw-normal"> /hari</span>@endif
            </div>
            <div class="text-small text-warning">&#9733; {{ number_format($l->rating_penjual, 1) }}</div>
        </div>
    </div>
    <div class="card-footer bg-transparent border-0 pt-0 text-small text-muted">
        {{ $l->nama_penjual }} &middot; {{ $l->nama_safezone ?? $l->kota_penjual }}
    </div>
</div>

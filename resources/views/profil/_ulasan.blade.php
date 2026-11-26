@php use App\Support\Fmt; $total = max(1, $distribusi->sum()); @endphp
<div class="card"><div class="card-body">
    <h5>Ulasan & Reputasi</h5>
    <div class="d-flex align-items-center gap-4 mb-3">
        <div class="display-5 fw-bold">{{ number_format($rata, 1) }}<small class="text-muted fs-6">/5.0</small></div>
        <div class="flex-grow-1">
            @foreach ([5, 4, 3, 2, 1] as $r)
                <div class="d-flex align-items-center gap-2 text-small"><span>{{ $r }}★</span><div class="progress flex-grow-1" style="height: 6px;"><div class="progress-bar" style="width: {{ round(($distribusi[$r] ?? 0) / $total * 100) }}%"></div></div><span>{{ $distribusi[$r] ?? 0 }}</span></div>
            @endforeach
        </div>
    </div>
    @forelse ($ulasan as $u)
        <div class="border-top py-2"><div class="d-flex justify-content-between"><strong>{{ $u->nama_reviewer }}</strong><span class="text-warning">{{ str_repeat('★', $u->rating) }}</span></div>
            <div class="text-small text-muted">{{ Fmt::tipe($u->tipe_layanan) }} · {{ $u->judul_barang }} · {{ Fmt::tgl($u->created_at) }}</div><div>{{ $u->komentar }}</div></div>
    @empty
        <div class="text-muted">Belum ada ulasan.</div>
    @endforelse
</div></div>

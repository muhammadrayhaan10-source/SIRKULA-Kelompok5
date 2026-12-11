@extends('layouts.app')
@section('title', $listing->judul)
@section('content')
    @php
        use App\Support\Fmt;
        $isUser = auth()->check() && auth()->user()->isUser();
        $guest = !auth()->check();
        $spek = $listing->spesifikasi ?? [];
        $diterimaUntukKeranjang = $tawaranSaya->firstWhere('status', 'DITERIMA');
    @endphp
    <div class="container">
        @include('layouts.partials.page-title', [
            'title' => $listing->judul,
            'sub' => Fmt::tipe($listing->tipe_layanan) . ' · ' . $listing->nama_kategori . ' · dilihat ' . $listing->jumlah_dilihat . 'x',
            'action' => '<a href="' . route('katalog.index', ['tipe' => $listing->tipe_layanan]) . '" class="btn btn-outline-secondary">&larr; Kembali</a>',
        ])

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <div class="card mb-4">
                    <img src="{{ Fmt::gambar($gambar->first()->url_gambar ?? $listing->gambar_utama) }}" class="card-img-top" style="max-height: 420px; object-fit: contain; background:#f1f5f4;" alt="{{ $listing->judul }}">
                    @if ($gambar->count() > 1)
                        <div class="card-body d-flex gap-2 flex-wrap">
                            @foreach ($gambar as $g)
                                <img src="{{ Fmt::gambar($g->url_gambar) }}" style="width: 72px; height: 72px; object-fit: cover;" class="rounded" alt="">
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="mb-3">Kondisi Barang</h5>
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-md-4"><div class="text-muted text-small">Kondisi</div><div class="fw-bold">{{ Fmt::label($listing->kondisi) }}</div></div>
                            @if ($listing->merek)<div class="col-6 col-md-4"><div class="text-muted text-small">Merek</div><div class="fw-bold">{{ $listing->merek }}</div></div>@endif
                            @foreach ($spek as $k => $v)
                                <div class="col-6 col-md-4"><div class="text-muted text-small">{{ $k }}</div><div class="fw-bold">{{ $v }}</div></div>
                            @endforeach
                        </div>
                        <h6>Catatan Penjual</h6>
                        <p class="mb-0">{{ $listing->deskripsi ?: 'Tidak ada catatan.' }}</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="mb-3">Ulasan untuk {{ $listing->nama_penjual }}</h5>
                        @forelse ($ulasan as $u)
                            <div class="border-bottom pb-2 mb-2">
                                <div class="d-flex justify-content-between"><strong>{{ $u->nama_reviewer }}</strong><span class="text-warning">{{ str_repeat('★', $u->rating) }}</span></div>
                                <div class="text-small text-muted">{{ Fmt::tipe($u->tipe_layanan) }} · {{ $u->judul_barang }}</div>
                                <div>{{ $u->komentar }}</div>
                            </div>
                        @empty
                            <div class="text-muted">Belum ada ulasan.</div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="display-6 text-primary fw-bold mb-1">
                            {{ Fmt::rp($listing->harga_tampil) }}@if ($listing->tipe_layanan === 'SEWA')<small class="text-muted fs-6"> /hari</small>@endif
                        </div>
                        @if ($listing->tipe_layanan === 'SEWA')
                            <div class="text-muted mb-2">Deposit {{ Fmt::rp($listing->deposit_sewa) }} · durasi {{ $listing->min_durasi_hari ?? 1 }}–{{ $listing->max_durasi_hari ?? '∞' }} hari · {{ $listing->stok }} unit</div>
                        @else
                            <div class="text-muted mb-2">Stok {{ $listing->stok }} · Status {!! Fmt::badge($listing->status) !!}</div>
                        @endif
                        <div class="escrow-note p-2 mb-3 text-small">
                            <strong>Buyer Protection:</strong> dana ditahan di SirkulaPay Escrow dan baru diteruskan ke penjual setelah barang lolos pengecekan di
                            <strong>SafeZone{{ $listing->nama_safezone ? ': ' . $listing->nama_safezone : '' }}</strong>.
                        </div>

                        @if ($guest)
                            <div class="alert alert-info mb-2">Anda belum login. Halaman ini bersifat baca saja untuk pengunjung.</div>
                            <a href="{{ route('login') }}" class="btn btn-primary w-100 mb-2">Masuk untuk Membeli / Menyewa</a>
                            <a href="{{ route('register') }}" class="btn btn-outline-primary w-100">Daftar Gratis</a>
                        @elseif (!$isUser)
                            <div class="alert alert-info mb-0">Anda masuk sebagai {{ auth()->user()->role->nama }}; transaksi hanya untuk akun pengguna.</div>
                        @elseif ($milikSendiri)
                            <a href="{{ route('listing.edit', $listing->listing_id) }}" class="btn btn-outline-primary w-100">Ini listing Anda · Edit</a>
                        @elseif ($listing->status !== 'AKTIF')
                            <div class="alert alert-warning mb-0">Barang ini sedang tidak tersedia.</div>
                        @else
                            @if ($listing->tipe_layanan === 'PRELOVED')
                                <form method="POST" class="mb-2">
                                    @csrf
                                    <input type="hidden" name="listing_id" value="{{ $listing->listing_id }}">
                                    <div class="input-group mb-2">
                                        <span class="input-group-text">Jumlah</span>
                                        <input type="number" name="jumlah" value="1" min="1" max="{{ $listing->stok }}" class="form-control">
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <button type="submit" formaction="{{ route('katalog.checkout', $listing->listing_id) }}" class="btn btn-primary w-100">Beli Sekarang</button>
                                        </div>
                                        <div class="col-6">
                                            <button type="submit" formaction="{{ route('keranjang.store') }}" class="btn btn-outline-primary w-100">+ Keranjang</button>
                                        </div>
                                    </div>
                                </form>
                            @elseif ($listing->tipe_layanan === 'SEWA')
                                <form method="POST" class="mb-2">
                                    @csrf
                                    <input type="hidden" name="listing_id" value="{{ $listing->listing_id }}">
                                    <div class="row g-2 mb-2">
                                        <div class="col-6"><label class="form-label text-small mb-0">Mulai sewa</label><input type="date" name="tgl_sewa_mulai" min="{{ now()->toDateString() }}" class="form-control" required></div>
                                        <div class="col-6"><label class="form-label text-small mb-0">Selesai sewa</label><input type="date" name="tgl_sewa_selesai" min="{{ now()->toDateString() }}" class="form-control" required></div>
                                    </div>
                                    <div class="input-group mb-2"><span class="input-group-text">Unit</span><input type="number" name="jumlah" value="1" min="1" max="{{ $listing->stok }}" class="form-control"></div>
                                    <div class="row g-2">
                                        <div class="col-6">
                                            <button type="submit" formaction="{{ route('katalog.checkout', $listing->listing_id) }}" class="btn btn-primary w-100">Sewa Sekarang</button>
                                        </div>
                                        <div class="col-6">
                                            <button type="submit" formaction="{{ route('keranjang.store') }}" class="btn btn-outline-primary w-100">+ Keranjang</button>
                                        </div>
                                    </div>
                                </form>
                                @if ($terisi->count())
                                    <div class="text-small text-muted mt-2 mb-2"><strong>Jadwal terisi:</strong>
                                        @foreach ($terisi as $t) {{ Fmt::tgl($t->tgl_sewa_mulai, 'd M') }}–{{ Fmt::tgl($t->tgl_sewa_selesai, 'd M') }} ({{ $t->jumlah }} unit)@if (!$loop->last), @endif @endforeach
                                    </div>
                                @endif
                            @endif

                            @if ($diterimaUntukKeranjang)
                                <form method="POST" class="mb-2">
                                    @csrf
                                    <input type="hidden" name="listing_id" value="{{ $listing->listing_id }}">
                                    <input type="hidden" name="offer_id" value="{{ $diterimaUntukKeranjang->offer_id }}">
                                    <div class="alert alert-success text-small mb-2">Penawaran "{{ $diterimaUntukKeranjang->nama_barang_tukar }}" diterima. Selisih bayar <strong>{{ Fmt::rp($diterimaUntukKeranjang->selisih_bayar) }}</strong>.</div>
                                    <div class="row g-2">
                                        <div class="col-7">
                                            <button type="submit" formaction="{{ route('katalog.checkout', $listing->listing_id) }}" class="btn btn-primary w-100">Checkout Tukar Tambah</button>
                                        </div>
                                        <div class="col-5">
                                            <button type="submit" formaction="{{ route('keranjang.store') }}" class="btn btn-outline-primary w-100">+ Keranjang</button>
                                        </div>
                                    </div>
                                </form>
                            @elseif ($listing->tipe_layanan === 'TUKAR_TAMBAH')
                                <div class="alert alert-light border text-small mb-2">Ajukan barang tukar tambah Anda terlebih dahulu untuk mendapatkan persetujuan harga dari penjual sebelum checkout.</div>
                            @endif

                            @if ($listing->tipe_layanan === 'TUKAR_TAMBAH' || ($listing->tipe_layanan === 'PRELOVED' && $listing->terima_tukar_tambah))
                                <button class="btn btn-outline-warning w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalTawar">Ajukan Tukar Tambah</button>
                            @endif
                            <form action="{{ route('chat.mulai', $listing->listing_id) }}" method="POST">@csrf
                                <button class="btn btn-outline-secondary w-100">Chat Penjual</button>
                            </form>
                        @endif
                    </div>
                </div>

                @if ($tawaranSaya->count())
                    <div class="card mb-4"><div class="card-body">
                        <h6>Penawaran Tukar Tambah Saya</h6>
                        @foreach ($tawaranSaya as $t)
                            <div class="border-bottom py-2">
                                <div class="d-flex justify-content-between"><strong>{{ $t->nama_barang_tukar }}</strong>{!! Fmt::badge($t->status) !!}</div>
                                <div class="text-small text-muted">Estimasi {{ Fmt::rp($t->estimasi_nilai) }} · selisih {{ Fmt::rp($t->selisih_bayar) }}</div>
                                @if ($t->catatan_penjual)<div class="text-small">Catatan penjual: {{ $t->catatan_penjual }}</div>@endif
                                @if ($t->status === 'MENUNGGU')
                                    <form action="{{ route('tawar.batal', $t->offer_id) }}" method="POST" class="mt-1">@csrf<button class="btn btn-sm btn-outline-danger">Batalkan</button></form>
                                @endif
                            </div>
                        @endforeach
                    </div></div>
                @endif

                <div class="card">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="flex-grow-1">
                            <div class="text-muted text-small">Penjual</div>
                            <a href="{{ route('profil.penjual', $listing->seller_id) }}" class="heading">{{ $listing->nama_penjual }}</a>
                            <div class="text-small text-muted">{{ $listing->kota_penjual }} · <span class="text-warning">★ {{ number_format($listing->rating_penjual, 1) }}</span> ({{ $listing->ulasan_penjual }} ulasan)</div>
                        </div>
                        <a href="{{ route('profil.penjual', $listing->seller_id) }}" class="btn btn-sm btn-outline-primary">Lihat Profil</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('modals')
    @if ($isUser && !$milikSendiri)
        <div class="modal fade" id="modalTawar" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <form action="{{ route('tawar.store', $listing->listing_id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title">Ajukan Tukar Tambah</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <p class="text-small text-muted">Harga target <strong>{{ Fmt::rp($listing->harga) }}</strong>. Selisih bayar = harga target − estimasi nilai barangmu (dihitung otomatis oleh database).</p>
                        <div class="mb-2"><label class="form-label">Nama barang yang ditukar</label><input name="nama_barang_tukar" class="form-control" required></div>
                        <div class="mb-2"><label class="form-label">Kondisi</label>
                            <select name="kondisi_barang" class="form-select">@foreach (['SEPERTI_BARU', 'BAIK', 'CUKUP', 'PERLU_PERBAIKAN'] as $k)<option value="{{ $k }}">{{ Fmt::label($k) }}</option>@endforeach</select></div>
                        <div class="mb-2"><label class="form-label">Estimasi nilai (Rp)</label><input type="number" name="estimasi_nilai" min="1" class="form-control" required></div>
                        <div class="mb-2"><label class="form-label">Deskripsi</label><textarea name="deskripsi_barang" rows="2" class="form-control"></textarea></div>
                        <div class="mb-2"><label class="form-label">Foto barang (opsional)</label><input type="file" name="foto_barang" accept="image/*" class="form-control"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Kirim Penawaran</button></div>
                </form>
            </div></div>
        </div>
    @endif
@endpush

@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
    @php
        use App\Support\Fmt;
        $voucherAktif = ($kode !== '' && $voucherPesan === 'Voucher berhasil dipasang.')
            ? \App\Models\Voucher::where('kode', $kode)->first()
            : null;
        $voucherJson = $voucherAktif ? [
            'tipe_diskon' => $voucherAktif->tipe_diskon,
            'nilai_diskon' => (float) $voucherAktif->nilai_diskon,
            'maks_diskon' => (float) $voucherAktif->maks_diskon,
            'min_belanja' => (float) $voucherAktif->min_belanja,
        ] : null;
    @endphp

    <style>
        .cart-item-row {
            transition: background-color 0.15s ease, border-color 0.15s ease;
            border: 1px solid #e9ecef;
            border-radius: 0.65rem;
        }
        .cart-item-row.is-available {
            cursor: pointer;
        }
        .cart-item-row.is-available:hover {
            background-color: rgba(25, 135, 84, 0.04);
            border-color: rgba(25, 135, 84, 0.25);
        }
        .cart-item-row.is-selected {
            background-color: rgba(25, 135, 84, 0.08);
            border-color: rgba(25, 135, 84, 0.45);
        }
    </style>

    <div class="container">
        @include('layouts.partials.page-title', ['title' => 'Keranjang', 'sub' => 'Pilih dan centang barang yang ingin dibayar; barang lainnya tetap tersimpan di keranjang.'])

        <ul class="nav tab-sirkula mb-4 gap-1">
            @foreach (['PRELOVED' => 'Preloved', 'SEWA' => 'Sewa Barang', 'TUKAR_TAMBAH' => 'Tukar Tambah'] as $k => $n)
                <li class="nav-item"><a class="nav-link {{ $tab === $k ? 'active' : '' }}" href="{{ route('keranjang.index', ['tab' => $k]) }}">{{ $n }} @if ($jumlahPerTab->get($k))<span class="badge bg-light text-dark">{{ $jumlahPerTab->get($k) }}</span>@endif</a></li>
            @endforeach
        </ul>

        @if ($item->isEmpty())
            <div class="card"><div class="card-body text-center py-5 text-muted">Keranjang {{ Fmt::tipe($tab) }} masih kosong. <a href="{{ route('katalog.index', ['tipe' => $tab]) }}">Cari barang</a></div></div>
        @else
            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <!-- Bar Pilih Semua -->
                    <div class="card mb-3">
                        <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between">
                            <div class="form-check m-0 d-flex align-items-center gap-2">
                                <input class="form-check-input mt-0" type="checkbox" id="checkAll" style="width: 1.15rem; height: 1.15rem; cursor: pointer;">
                                <label class="form-check-label fw-semibold" for="checkAll" style="cursor: pointer;">
                                    Pilih Semua (<span id="selectedCountLabel">0</span> dari {{ $item->where('status_listing', 'AKTIF')->count() }} barang terpilih)
                                </label>
                            </div>
                            <span class="text-small text-muted">Klik barang untuk memilih</span>
                        </div>
                    </div>

                    @foreach ($item->groupBy('seller_id') as $sid => $rows)
                        @php $adaAktif = $rows->contains(fn ($x) => $x->status_listing === 'AKTIF'); @endphp
                        <div class="card mb-3 seller-card" data-seller="{{ $sid }}">
                            <div class="card-header bg-transparent d-flex align-items-center gap-2">
                                <input class="form-check-input mt-0 seller-check" type="checkbox" data-seller="{{ $sid }}" {{ $adaAktif ? '' : 'disabled' }} style="width: 1.1rem; height: 1.1rem; cursor: pointer;">
                                <strong>{{ $rows->first()->nama_penjual }}</strong>
                                <span class="badge bg-success">Verifikasi</span>
                            </div>
                            <div class="card-body d-flex flex-column gap-2">
                                @foreach ($rows as $r)
                                    @php $aktif = $r->status_listing === 'AKTIF'; @endphp
                                    <div class="d-flex gap-3 p-2 align-items-center cart-item-row {{ $aktif ? 'is-available' : 'opacity-75' }}"
                                         data-id="{{ $r->cart_item_id }}"
                                         data-seller="{{ $sid }}"
                                         data-seller-name="{{ $r->nama_penjual }}"
                                         data-subtotal="{{ (float) $r->subtotal_item }}"
                                         data-potongan="{{ (float) ($r->estimasi_nilai ?? 0) }}"
                                         data-deposit="{{ (float) ($r->deposit_item ?? 0) }}">
                                        <input class="form-check-input mt-0 flex-shrink-0 cart-item-check"
                                               type="checkbox"
                                               value="{{ $r->cart_item_id }}"
                                               data-seller="{{ $sid }}"
                                               {{ $aktif ? '' : 'disabled' }}
                                               style="width: 1.15rem; height: 1.15rem; cursor: pointer;">
                                        <img src="{{ Fmt::gambar($r->gambar_utama) }}" style="width: 72px; height: 72px; object-fit: cover;" class="rounded flex-shrink-0" alt="">
                                        <div class="flex-grow-1">
                                            <a href="{{ route('katalog.show', $r->listing_id) }}" class="heading">{{ $r->judul }}</a>
                                            @if ($r->tipe_layanan === 'SEWA')
                                                <div class="text-small text-muted">{{ Fmt::tgl($r->tgl_sewa_mulai) }} – {{ Fmt::tgl($r->tgl_sewa_selesai) }} · {{ $r->durasi_hari }} hari × {{ Fmt::rp($r->harga_sewa_per_hari) }} · deposit {{ Fmt::rp($r->deposit_item) }}</div>
                                            @elseif ($r->offer_id)
                                                <div class="text-small text-muted">Tukar dengan <strong>{{ $r->nama_barang_tukar }}</strong> (dihargai {{ Fmt::rp($r->estimasi_nilai) }})</div>
                                            @else
                                                <div class="text-small text-muted">{{ $r->jumlah }} × {{ Fmt::rp($r->harga) }}</div>
                                            @endif
                                            @if (!$aktif)<span class="badge bg-danger">Tidak tersedia</span>@endif
                                        </div>
                                        <div class="fw-bold text-nowrap">{{ Fmt::rp($r->subtotal_item) }}</div>
                                        <form action="{{ route('keranjang.destroy', $r->cart_item_id) }}" method="POST" class="m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="col-12 col-lg-4">
                    <div class="card mb-3"><div class="card-body">
                        <h6>Voucher Promo</h6>
                        <form method="GET" class="input-group mb-2">
                            <input type="hidden" name="tab" value="{{ $tab }}">
                            <input name="voucher" value="{{ $kode }}" class="form-control" placeholder="NAMA VOUCHER">
                            <button class="btn btn-outline-primary">Pasang</button>
                        </form>
                        @if ($voucherPesan)<div class="text-small {{ str_contains($voucherPesan, 'berhasil') ? 'text-success' : 'text-danger' }}">{{ $voucherPesan }}</div>@endif
                        @if ($voucherTersedia->count())
                            <div class="text-small text-muted mt-2">Tersedia: @foreach ($voucherTersedia as $v)<a href="{{ route('keranjang.index', ['tab' => $tab, 'voucher' => $v->kode]) }}" class="badge bg-light text-primary">{{ $v->kode }}</a> @endforeach</div>
                        @endif
                    </div></div>

                    <div class="card"><div class="card-body">
                        <h6>Rincian Pembayaran</h6>
                        <div id="ringkasanContainer">
                            <div class="text-small text-muted border-bottom pb-2 mb-2">Belum ada barang yang dicentang.</div>
                        </div>
                        <div class="d-flex justify-content-between fs-5 fw-bold mb-3">
                            <span>Total</span>
                            <span class="text-primary" id="grandTotalText">Rp 0</span>
                        </div>
                        <form action="{{ route('keranjang.checkout') }}" method="POST" id="checkoutForm">
                            @csrf
                            <input type="hidden" name="tipe" value="{{ $tab }}">
                            <input type="hidden" name="voucher" value="{{ $kode }}">
                            <div id="selectedInputsContainer"></div>
                            <label class="form-label text-small">SafeZone serah terima (opsional)</label>
                            <select name="safezone_id" class="form-select mb-3">
                                <option value="">Ikuti SafeZone penjual</option>
                                @foreach ($safezones as $z)<option value="{{ $z->safezone_id }}">{{ $z->nama_lokasi }}</option>@endforeach
                            </select>
                            <button type="submit" id="btnCheckout" class="btn btn-primary w-100" disabled>Pilih Barang untuk Checkout</button>
                        </form>
                    </div></div>
                </div>
            </div>

            <script>
                document.addEventListener('DOMContentLoaded', function () {
                    const voucherData = @json($voucherJson);
                    const checkAll = document.getElementById('checkAll');
                    const sellerChecks = Array.from(document.querySelectorAll('.seller-check'));
                    const itemRows = Array.from(document.querySelectorAll('.cart-item-row'));
                    const itemChecks = Array.from(document.querySelectorAll('.cart-item-check'));
                    const ringkasanContainer = document.getElementById('ringkasanContainer');
                    const grandTotalText = document.getElementById('grandTotalText');
                    const selectedCountLabel = document.getElementById('selectedCountLabel');
                    const selectedInputsContainer = document.getElementById('selectedInputsContainer');
                    const btnCheckout = document.getElementById('btnCheckout');

                    function formatRp(angka) {
                        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
                    }

                    function hitungBiayaLayanan(dasar) {
                        if (dasar <= 0) return 0;
                        return Math.min(Math.max(Math.round(dasar * 0.02), 2000), 20000);
                    }

                    function updateState() {
                        const enabledChecks = itemChecks.filter(cb => !cb.disabled);
                        const checkedChecks = enabledChecks.filter(cb => cb.checked);

                        selectedInputsContainer.innerHTML = '';
                        itemRows.forEach(row => {
                            const cb = row.querySelector('.cart-item-check');
                            if (cb && cb.checked && !cb.disabled) {
                                row.classList.add('is-selected');
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = 'selected_items[]';
                                input.value = cb.value;
                                selectedInputsContainer.appendChild(input);
                            } else {
                                row.classList.remove('is-selected');
                            }
                        });

                        sellerChecks.forEach(sc => {
                            const sid = sc.dataset.seller;
                            const group = enabledChecks.filter(cb => cb.dataset.seller === sid);
                            if (group.length === 0) {
                                sc.checked = false;
                                sc.indeterminate = false;
                            } else {
                                const checkedCount = group.filter(cb => cb.checked).length;
                                sc.checked = checkedCount === group.length;
                                sc.indeterminate = checkedCount > 0 && checkedCount < group.length;
                            }
                        });

                        if (enabledChecks.length === 0) {
                            checkAll.checked = false;
                            checkAll.indeterminate = false;
                        } else {
                            checkAll.checked = checkedChecks.length === enabledChecks.length;
                            checkAll.indeterminate = checkedChecks.length > 0 && checkedChecks.length < enabledChecks.length;
                        }

                        selectedCountLabel.textContent = checkedChecks.length;

                        const perSeller = new Map();
                        itemRows.forEach(row => {
                            const cb = row.querySelector('.cart-item-check');
                            if (!cb || !cb.checked || cb.disabled) return;
                            const sid = row.dataset.seller;
                            if (!perSeller.has(sid)) {
                                perSeller.set(sid, {
                                    penjual: row.dataset.sellerName,
                                    subtotal: 0,
                                    potongan: 0,
                                    deposit: 0
                                });
                            }
                            const acc = perSeller.get(sid);
                            acc.subtotal += parseFloat(row.dataset.subtotal || '0');
                            acc.potongan += parseFloat(row.dataset.potongan || '0');
                            acc.deposit += parseFloat(row.dataset.deposit || '0');
                        });

                        if (perSeller.size === 0) {
                            ringkasanContainer.innerHTML = '<div class="text-small text-muted border-bottom pb-2 mb-2">Belum ada barang yang dicentang.</div>';
                            grandTotalText.textContent = 'Rp 0';
                            btnCheckout.disabled = true;
                            btnCheckout.textContent = 'Pilih Barang untuk Checkout';
                            return;
                        }

                        let html = '';
                        let grandTotal = 0;
                        let voucherDipakai = false;

                        perSeller.forEach(g => {
                            const potongan = Math.min(g.potongan, g.subtotal);
                            const dasar = Math.max(g.subtotal - potongan, 0);
                            let diskon = 0;

                            if (voucherData && !voucherDipakai && dasar >= voucherData.min_belanja) {
                                if (voucherData.tipe_diskon === 'PERSEN') {
                                    diskon = Math.round(dasar * voucherData.nilai_diskon / 100);
                                    if (voucherData.maks_diskon > 0) {
                                        diskon = Math.min(diskon, voucherData.maks_diskon);
                                    }
                                } else {
                                    diskon = voucherData.nilai_diskon;
                                }
                                diskon = Math.min(diskon, dasar);
                                if (diskon > 0) voucherDipakai = true;
                            }

                            const biaya = hitungBiayaLayanan(dasar);
                            const total = dasar - diskon + biaya + g.deposit;
                            grandTotal += total;

                            html += `<div class="border-bottom pb-2 mb-2 text-small">
                                <div class="fw-bold">${g.penjual}</div>
                                <div class="d-flex justify-content-between"><span>Subtotal</span><span>${formatRp(g.subtotal)}</span></div>
                                ${potongan > 0 ? `<div class="d-flex justify-content-between text-success"><span>Potongan tukar tambah</span><span>− ${formatRp(potongan)}</span></div>` : ''}
                                ${diskon > 0 ? `<div class="d-flex justify-content-between text-success"><span>Diskon voucher</span><span>− ${formatRp(diskon)}</span></div>` : ''}
                                ${g.deposit > 0 ? `<div class="d-flex justify-content-between"><span>Deposit sewa (dikembalikan)</span><span>${formatRp(g.deposit)}</span></div>` : ''}
                                <div class="d-flex justify-content-between"><span>Biaya layanan &amp; asuransi</span><span>${formatRp(biaya)}</span></div>
                                <div class="d-flex justify-content-between fw-bold"><span>Total pesanan</span><span>${formatRp(total)}</span></div>
                            </div>`;
                        });

                        ringkasanContainer.innerHTML = html;
                        grandTotalText.textContent = formatRp(grandTotal);
                        btnCheckout.disabled = false;
                        btnCheckout.textContent = `Checkout Sekarang (${checkedChecks.length} barang)`;
                    }

                    itemRows.forEach(row => {
                        row.addEventListener('click', function (e) {
                            if (e.target.closest('a, button, form, input, label')) return;
                            const cb = row.querySelector('.cart-item-check');
                            if (!cb || cb.disabled) return;
                            cb.checked = !cb.checked;
                            updateState();
                        });
                    });

                    itemChecks.forEach(cb => cb.addEventListener('change', updateState));

                    sellerChecks.forEach(sc => {
                        sc.addEventListener('change', function () {
                            const sid = sc.dataset.seller;
                            itemChecks.forEach(cb => {
                                if (!cb.disabled && cb.dataset.seller === sid) {
                                    cb.checked = sc.checked;
                                }
                            });
                            updateState();
                        });
                    });

                    checkAll.addEventListener('change', function () {
                        itemChecks.forEach(cb => {
                            if (!cb.disabled) cb.checked = checkAll.checked;
                        });
                        updateState();
                    });

                    updateState();
                });
            </script>
        @endif
    </div>
@endsection

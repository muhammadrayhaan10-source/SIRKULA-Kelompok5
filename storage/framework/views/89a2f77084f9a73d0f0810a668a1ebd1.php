<?php $__env->startSection('title', $listing->judul); ?>
<?php $__env->startSection('content'); ?>
    <?php
        use App\Support\Fmt;
        $isUser = auth()->check() && auth()->user()->isUser();
        $guest = !auth()->check();
        $spek = $listing->spesifikasi ?? [];
        $diterimaUntukKeranjang = $tawaranSaya->firstWhere('status', 'DITERIMA');
    ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', [
            'title' => $listing->judul,
            'sub' => Fmt::tipe($listing->tipe_layanan) . ' · ' . $listing->nama_kategori . ' · dilihat ' . $listing->jumlah_dilihat . 'x',
            'action' => '<a href="' . route('katalog.index', ['tipe' => $listing->tipe_layanan]) . '" class="btn btn-outline-secondary">&larr; Kembali</a>',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="row g-4">
            <div class="col-12 col-lg-7">
                <div class="card mb-4">
                    <img src="<?php echo e(Fmt::gambar($gambar->first()->url_gambar ?? $listing->gambar_utama)); ?>" class="card-img-top" style="max-height: 420px; object-fit: contain; background:#f1f5f4;" alt="<?php echo e($listing->judul); ?>">
                    <?php if($gambar->count() > 1): ?>
                        <div class="card-body d-flex gap-2 flex-wrap">
                            <?php $__currentLoopData = $gambar; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <img src="<?php echo e(Fmt::gambar($g->url_gambar)); ?>" style="width: 72px; height: 72px; object-fit: cover;" class="rounded" alt="">
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="mb-3">Kondisi Barang</h5>
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-md-4"><div class="text-muted text-small">Kondisi</div><div class="fw-bold"><?php echo e(Fmt::label($listing->kondisi)); ?></div></div>
                            <?php if($listing->merek): ?><div class="col-6 col-md-4"><div class="text-muted text-small">Merek</div><div class="fw-bold"><?php echo e($listing->merek); ?></div></div><?php endif; ?>
                            <?php $__currentLoopData = $spek; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <div class="col-6 col-md-4"><div class="text-muted text-small"><?php echo e($k); ?></div><div class="fw-bold"><?php echo e($v); ?></div></div>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </div>
                        <h6>Catatan Penjual</h6>
                        <p class="mb-0"><?php echo e($listing->deskripsi ?: 'Tidak ada catatan.'); ?></p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="mb-3">Ulasan untuk <?php echo e($listing->nama_penjual); ?></h5>
                        <?php $__empty_1 = true; $__currentLoopData = $ulasan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <div class="border-bottom pb-2 mb-2">
                                <div class="d-flex justify-content-between"><strong><?php echo e($u->nama_reviewer); ?></strong><span class="text-warning"><?php echo e(str_repeat('★', $u->rating)); ?></span></div>
                                <div class="text-small text-muted"><?php echo e(Fmt::tipe($u->tipe_layanan)); ?> · <?php echo e($u->judul_barang); ?></div>
                                <div><?php echo e($u->komentar); ?></div>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <div class="text-muted">Belum ada ulasan.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card mb-4">
                    <div class="card-body">
                        <div class="display-6 text-primary fw-bold mb-1">
                            <?php echo e(Fmt::rp($listing->harga_tampil)); ?><?php if($listing->tipe_layanan === 'SEWA'): ?><small class="text-muted fs-6"> /hari</small><?php endif; ?>
                        </div>
                        <?php if($listing->tipe_layanan === 'SEWA'): ?>
                            <div class="text-muted mb-2">Deposit <?php echo e(Fmt::rp($listing->deposit_sewa)); ?> · durasi <?php echo e($listing->min_durasi_hari ?? 1); ?>–<?php echo e($listing->max_durasi_hari ?? '∞'); ?> hari · <?php echo e($listing->stok); ?> unit</div>
                        <?php else: ?>
                            <div class="text-muted mb-2">Stok <?php echo e($listing->stok); ?> · Status <?php echo Fmt::badge($listing->status); ?></div>
                        <?php endif; ?>
                        <div class="escrow-note p-2 mb-3 text-small">
                            <strong>Buyer Protection:</strong> dana ditahan di SirkulaPay Escrow dan baru diteruskan ke penjual setelah barang lolos pengecekan di
                            <strong>SafeZone<?php echo e($listing->nama_safezone ? ': ' . $listing->nama_safezone : ''); ?></strong>.
                        </div>

                        <?php if($guest): ?>
                            <div class="alert alert-info mb-2">Anda belum login. Halaman ini bersifat baca saja untuk pengunjung.</div>
                            <a href="<?php echo e(route('login')); ?>" class="btn btn-primary w-100 mb-2">Masuk untuk Membeli / Menyewa</a>
                            <a href="<?php echo e(route('register')); ?>" class="btn btn-outline-primary w-100">Daftar Gratis</a>
                        <?php elseif(!$isUser): ?>
                            <div class="alert alert-info mb-0">Anda masuk sebagai <?php echo e(auth()->user()->role->nama); ?>; transaksi hanya untuk akun pengguna.</div>
                        <?php elseif($milikSendiri): ?>
                            <a href="<?php echo e(route('listing.edit', $listing->listing_id)); ?>" class="btn btn-outline-primary w-100">Ini listing Anda · Edit</a>
                        <?php elseif($listing->status !== 'AKTIF'): ?>
                            <div class="alert alert-warning mb-0">Barang ini sedang tidak tersedia.</div>
                        <?php else: ?>
                            <?php if($listing->tipe_layanan === 'PRELOVED'): ?>
                                <form action="<?php echo e(route('keranjang.store')); ?>" method="POST" class="mb-2">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listing_id" value="<?php echo e($listing->listing_id); ?>">
                                    <div class="input-group mb-2">
                                        <span class="input-group-text">Jumlah</span>
                                        <input type="number" name="jumlah" value="1" min="1" max="<?php echo e($listing->stok); ?>" class="form-control">
                                    </div>
                                    <button class="btn btn-primary w-100">Masukkan Keranjang</button>
                                </form>
                            <?php elseif($listing->tipe_layanan === 'SEWA'): ?>
                                <form action="<?php echo e(route('keranjang.store')); ?>" method="POST" class="mb-2">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listing_id" value="<?php echo e($listing->listing_id); ?>">
                                    <div class="row g-2 mb-2">
                                        <div class="col-6"><label class="form-label text-small mb-0">Mulai sewa</label><input type="date" name="tgl_sewa_mulai" min="<?php echo e(now()->toDateString()); ?>" class="form-control" required></div>
                                        <div class="col-6"><label class="form-label text-small mb-0">Selesai sewa</label><input type="date" name="tgl_sewa_selesai" min="<?php echo e(now()->toDateString()); ?>" class="form-control" required></div>
                                    </div>
                                    <div class="input-group mb-2"><span class="input-group-text">Unit</span><input type="number" name="jumlah" value="1" min="1" max="<?php echo e($listing->stok); ?>" class="form-control"></div>
                                    <button class="btn btn-primary w-100">Booking &amp; Masukkan Keranjang</button>
                                </form>
                                <?php if($terisi->count()): ?>
                                    <div class="text-small text-muted mt-2"><strong>Jadwal terisi:</strong>
                                        <?php $__currentLoopData = $terisi; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?> <?php echo e(Fmt::tgl($t->tgl_sewa_mulai, 'd M')); ?>–<?php echo e(Fmt::tgl($t->tgl_sewa_selesai, 'd M')); ?> (<?php echo e($t->jumlah); ?> unit)<?php if(!$loop->last): ?>, <?php endif; ?> <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                                    </div>
                                <?php endif; ?>
                            <?php elseif($diterimaUntukKeranjang): ?>
                                <form action="<?php echo e(route('keranjang.store')); ?>" method="POST" class="mb-2">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="listing_id" value="<?php echo e($listing->listing_id); ?>">
                                    <input type="hidden" name="offer_id" value="<?php echo e($diterimaUntukKeranjang->offer_id); ?>">
                                    <div class="alert alert-success text-small">Penawaran "<?php echo e($diterimaUntukKeranjang->nama_barang_tukar); ?>" diterima. Selisih bayar <strong><?php echo e(Fmt::rp($diterimaUntukKeranjang->selisih_bayar)); ?></strong>.</div>
                                    <button class="btn btn-primary w-100">Lanjut Tukar Tambah (Keranjang)</button>
                                </form>
                            <?php endif; ?>

                            <?php if($listing->tipe_layanan === 'TUKAR_TAMBAH' || ($listing->tipe_layanan === 'PRELOVED' && $listing->terima_tukar_tambah)): ?>
                                <button class="btn btn-outline-warning w-100 mb-2" data-bs-toggle="modal" data-bs-target="#modalTawar">Ajukan Tukar Tambah</button>
                            <?php endif; ?>
                            <form action="<?php echo e(route('chat.mulai', $listing->listing_id)); ?>" method="POST"><?php echo csrf_field(); ?>
                                <button class="btn btn-outline-secondary w-100">Chat Penjual</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if($tawaranSaya->count()): ?>
                    <div class="card mb-4"><div class="card-body">
                        <h6>Penawaran Tukar Tambah Saya</h6>
                        <?php $__currentLoopData = $tawaranSaya; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <div class="border-bottom py-2">
                                <div class="d-flex justify-content-between"><strong><?php echo e($t->nama_barang_tukar); ?></strong><?php echo Fmt::badge($t->status); ?></div>
                                <div class="text-small text-muted">Estimasi <?php echo e(Fmt::rp($t->estimasi_nilai)); ?> · selisih <?php echo e(Fmt::rp($t->selisih_bayar)); ?></div>
                                <?php if($t->catatan_penjual): ?><div class="text-small">Catatan penjual: <?php echo e($t->catatan_penjual); ?></div><?php endif; ?>
                                <?php if($t->status === 'MENUNGGU'): ?>
                                    <form action="<?php echo e(route('tawar.batal', $t->offer_id)); ?>" method="POST" class="mt-1"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-danger">Batalkan</button></form>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div></div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="flex-grow-1">
                            <div class="text-muted text-small">Penjual</div>
                            <a href="<?php echo e(route('profil.penjual', $listing->seller_id)); ?>" class="heading"><?php echo e($listing->nama_penjual); ?></a>
                            <div class="text-small text-muted"><?php echo e($listing->kota_penjual); ?> · <span class="text-warning">★ <?php echo e(number_format($listing->rating_penjual, 1)); ?></span> (<?php echo e($listing->ulasan_penjual); ?> ulasan)</div>
                        </div>
                        <a href="<?php echo e(route('profil.penjual', $listing->seller_id)); ?>" class="btn btn-sm btn-outline-primary">Lihat Profil</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php $__env->startPush('modals'); ?>
    <?php if($isUser && !$milikSendiri): ?>
        <div class="modal fade" id="modalTawar" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog"><div class="modal-content">
                <form action="<?php echo e(route('tawar.store', $listing->listing_id)); ?>" method="POST" enctype="multipart/form-data">
                    <?php echo csrf_field(); ?>
                    <div class="modal-header"><h5 class="modal-title">Ajukan Tukar Tambah</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <div class="modal-body">
                        <p class="text-small text-muted">Harga target <strong><?php echo e(Fmt::rp($listing->harga)); ?></strong>. Selisih bayar = harga target − estimasi nilai barangmu (dihitung otomatis oleh database).</p>
                        <div class="mb-2"><label class="form-label">Nama barang yang ditukar</label><input name="nama_barang_tukar" class="form-control" required></div>
                        <div class="mb-2"><label class="form-label">Kondisi</label>
                            <select name="kondisi_barang" class="form-select"><?php $__currentLoopData = ['SEPERTI_BARU', 'BAIK', 'CUKUP', 'PERLU_PERBAIKAN']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>"><?php echo e(Fmt::label($k)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                        <div class="mb-2"><label class="form-label">Estimasi nilai (Rp)</label><input type="number" name="estimasi_nilai" min="1" class="form-control" required></div>
                        <div class="mb-2"><label class="form-label">Deskripsi</label><textarea name="deskripsi_barang" rows="2" class="form-control"></textarea></div>
                        <div class="mb-2"><label class="form-label">Foto barang (opsional)</label><input type="file" name="foto_barang" accept="image/*" class="form-control"></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Kirim Penawaran</button></div>
                </form>
            </div></div>
        </div>
    <?php endif; ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/katalog/show.blade.php ENDPATH**/ ?>
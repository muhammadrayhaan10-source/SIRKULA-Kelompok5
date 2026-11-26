<?php $__env->startSection('title', 'Listing Saya'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', [
            'title' => 'Listing Saya', 'sub' => 'Kelola barang yang dijual, ditukar, dan disewakan.',
            'action' => '<a href="' . route('listing.create', ['tipe' => $tab]) . '" class="btn btn-primary">+ Tambah Barang Baru</a>',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <ul class="nav tab-sirkula mb-4 gap-1">
            <?php $__currentLoopData = ['PRELOVED' => 'Preloved', 'SEWA' => 'Sewa Barang', 'TUKAR_TAMBAH' => 'Tukar Tambah']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="nav-item"><a class="nav-link <?php echo e($tab === $k ? 'active' : ''); ?>" href="<?php echo e(route('listing.index', ['tab' => $k])); ?>"><?php echo e($n); ?></a></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Barang aktif</div><div class="fs-4 fw-bold"><?php echo e($ringkas['aktif']); ?></div></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Transaksi selesai</div><div class="fs-4 fw-bold"><?php echo e($ringkas['selesai']); ?></div></div></div></div>
        </div>

        <?php if($permintaan->count()): ?>
            <h5>Permintaan Baru (<?php echo e($permintaan->count()); ?>)</h5>
            <?php $__currentLoopData = $permintaan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="card mb-2 border-primary"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    <div class="flex-grow-1"><strong><?php echo e($p->judul_barang); ?></strong><div class="text-small text-muted">Pembeli <?php echo e($p->nama_pembeli); ?> · <?php echo e($p->kode_order); ?> · pendapatan <?php echo e(Fmt::rp($p->subtotal - $p->potongan_tukar_tambah)); ?></div></div>
                    <a href="<?php echo e(route('pesanan.show', $p->order_id)); ?>" class="btn btn-sm btn-primary">Tanggapi</a>
                </div></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
        <?php if($berjalan->count()): ?>
            <h5 class="mt-3">Sedang Berjalan</h5>
            <?php $__currentLoopData = $berjalan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="card mb-2"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                    <div class="flex-grow-1"><strong><?php echo e($p->judul_barang); ?></strong><div class="text-small text-muted"><?php echo e($p->nama_pembeli); ?> · <?php echo e($p->kode_order); ?></div></div>
                    <?php echo Fmt::badge($p->status); ?><a href="<?php echo e(route('pesanan.show', $p->order_id)); ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                </div></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>
        <?php if($tawaran->count()): ?>
            <h5 class="mt-3">Permintaan Tukar Tambah (<?php echo e($tawaran->count()); ?>)</h5>
            <?php $__currentLoopData = $tawaran; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="card mb-2"><div class="card-body">
                    <div class="d-flex justify-content-between"><strong><?php echo e($t->nama_pembeli); ?> menawar "<?php echo e($t->nama_barang_tukar); ?>"</strong><span class="text-muted text-small"><?php echo e(Fmt::tgl($t->created_at)); ?></span></div>
                    <div class="text-small">Untuk: <?php echo e($t->judul_listing); ?> (<?php echo e(Fmt::rp($t->harga_listing)); ?>) · kondisi <?php echo e(Fmt::label($t->kondisi_barang)); ?> · estimasi <?php echo e(Fmt::rp($t->estimasi_nilai)); ?> · selisih bayar <?php echo e(Fmt::rp($t->selisih_bayar)); ?></div>
                    <?php if($t->deskripsi_barang): ?><div class="text-small text-muted"><?php echo e($t->deskripsi_barang); ?></div><?php endif; ?>
                    <form action="<?php echo e(route('tawar.tanggapi', $t->offer_id)); ?>" method="POST" class="d-flex gap-2 mt-2">
                        <?php echo csrf_field(); ?>
                        <input name="catatan_penjual" class="form-control form-control-sm" placeholder="Catatan untuk pembeli (opsional)">
                        <button name="terima" value="0" class="btn btn-sm btn-outline-danger">Tolak</button>
                        <button name="terima" value="1" class="btn btn-sm btn-primary">Terima</button>
                    </form>
                </div></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center mt-4 mb-2">
            <h5 class="mb-0">Daftar Listing <?php echo e(Fmt::tipe($tab)); ?></h5>
            <form method="GET" class="input-group" style="max-width: 320px;"><input type="hidden" name="tab" value="<?php echo e($tab); ?>"><input name="q" value="<?php echo e($q); ?>" class="form-control form-control-sm" placeholder="Cari judul"><button class="btn btn-sm btn-outline-primary">Cari</button></form>
        </div>
        <div class="row g-3">
            <?php $__empty_1 = true; $__currentLoopData = $listing; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="col-12 col-md-6 col-xl-4"><div class="card h-100"><div class="card-body d-flex gap-3">
                    <img src="<?php echo e(Fmt::gambar($l->gambar_utama)); ?>" style="width: 80px; height: 80px; object-fit: cover;" class="rounded" alt="">
                    <div class="flex-grow-1">
                        <a href="<?php echo e(route('katalog.show', $l->listing_id)); ?>" class="heading"><?php echo e($l->judul); ?></a>
                        <div class="text-primary fw-bold"><?php echo e(Fmt::rp($l->harga_tampil)); ?><?php if($l->tipe_layanan === 'SEWA'): ?> /hari <?php endif; ?></div>
                        <div class="text-small">Stok <?php echo e($l->stok); ?> · <?php echo Fmt::badge($l->status); ?></div>
                        <div class="mt-2 d-flex gap-1">
                            <a href="<?php echo e(route('listing.edit', $l->listing_id)); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <?php if(in_array($l->status, ['DRAFT', 'DITOLAK'])): ?>
                                <form action="<?php echo e(route('listing.ajukan', $l->listing_id)); ?>" method="POST"><?php echo csrf_field(); ?><button class="btn btn-sm btn-primary">Ajukan ke Admin</button></form>
                            <?php elseif(in_array($l->status, ['AKTIF', 'NONAKTIF'])): ?>
                                <form action="<?php echo e(route('listing.status', $l->listing_id)); ?>" method="POST"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?><button class="btn btn-sm btn-outline-secondary"><?php echo e($l->status === 'AKTIF' ? 'Nonaktifkan' : 'Aktifkan'); ?></button></form>
                            <?php endif; ?>
                            <form action="<?php echo e(route('listing.destroy', $l->listing_id)); ?>" method="POST" onsubmit="return confirm('Hapus listing ini?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form>
                        </div>
                    </div>
                </div></div></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">Belum ada listing. Klik "Tambah Barang Baru".</div></div></div>
            <?php endif; ?>
        </div>
        <div class="mt-3"><?php echo e($listing->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/listing/index.blade.php ENDPATH**/ ?>
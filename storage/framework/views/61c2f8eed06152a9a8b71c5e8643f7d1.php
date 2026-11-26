<?php $__env->startSection('title', 'Dashboard'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Halo, ' . auth()->user()->nama, 'sub' => 'Ringkasan aktivitas sirkulasi barangmu.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><a href="<?php echo e(route('dompet.index')); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Saldo SirkulaPay</div><div class="fs-5 fw-bold text-primary"><?php echo e(Fmt::rp($stat['saldo'])); ?></div></div></a></div>
            <div class="col-6 col-md-3"><a href="<?php echo e(route('pesanan.index', ['peran' => 'beli', 'status' => 'MENUNGGU_PEMBAYARAN'])); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Perlu dibayar</div><div class="fs-4 fw-bold <?php echo e($stat['perlu_bayar'] ? 'text-warning' : ''); ?>"><?php echo e($stat['perlu_bayar']); ?></div></div></a></div>
            <div class="col-6 col-md-3"><a href="<?php echo e(route('pesanan.index', ['peran' => 'beli'])); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Pembelian / sewa berjalan</div><div class="fs-4 fw-bold"><?php echo e($stat['pembelian_aktif']); ?></div></div></a></div>
            <div class="col-6 col-md-3"><a href="<?php echo e(route('keranjang.index')); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Isi keranjang</div><div class="fs-4 fw-bold"><?php echo e($stat['keranjang']); ?></div></div></a></div>
            <div class="col-6 col-md-3"><a href="<?php echo e(route('listing.index')); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Pesanan perlu ditanggapi</div><div class="fs-4 fw-bold <?php echo e($stat['perlu_ditanggapi'] ? 'text-warning' : ''); ?>"><?php echo e($stat['perlu_ditanggapi']); ?></div></div></a></div>
            <div class="col-6 col-md-3"><a href="<?php echo e(route('pesanan.index', ['peran' => 'jual'])); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Penjualan berjalan</div><div class="fs-4 fw-bold"><?php echo e($stat['penjualan_aktif']); ?></div></div></a></div>
            <div class="col-6 col-md-3"><a href="<?php echo e(route('listing.index', ['tab' => 'TUKAR_TAMBAH'])); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Tawaran tukar tambah masuk</div><div class="fs-4 fw-bold <?php echo e($stat['tawaran_masuk'] ? 'text-warning' : ''); ?>"><?php echo e($stat['tawaran_masuk']); ?></div></div></a></div>
            <div class="col-6 col-md-3"><a href="<?php echo e(route('listing.index')); ?>" class="card h-100"><div class="card-body"><div class="text-muted text-small">Listing aktif / diajukan</div><div class="fs-4 fw-bold"><?php echo e($stat['listing_aktif']); ?> <span class="text-muted fs-6">/ <?php echo e($stat['listing_diajukan']); ?></span></div></div></a></div>
        </div>

        <?php $__currentLoopData = $ditolak; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <div class="alert alert-danger">Listing <strong><?php echo e($p->listing->judul); ?></strong> ditolak admin: <?php echo e($p->catatan_admin); ?> <a href="<?php echo e(route('listing.edit', $p->listing_id)); ?>" class="alert-link">Perbaiki &amp; ajukan ulang</a></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

        <div class="row g-4">
            <div class="col-12 col-lg-7"><div class="card"><div class="card-body">
                <h6>Transaksi terbaru</h6>
                <?php $__empty_1 = true; $__currentLoopData = $terbaru; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                    <div class="d-flex justify-content-between border-bottom py-2 align-items-center">
                        <div><a href="<?php echo e(route('pesanan.show', $o->order_id)); ?>" class="heading"><?php echo e(\Illuminate\Support\Str::limit($o->judul_barang, 40)); ?></a>
                            <div class="text-small text-muted"><?php echo e($o->kode_order); ?> · <?php echo e(Fmt::tipe($o->tipe_layanan)); ?> · <?php echo e((int) $o->buyer_id === (int) auth()->id() ? 'sebagai pembeli' : 'sebagai penjual'); ?></div></div>
                        <?php echo Fmt::badge($o->status); ?>

                    </div>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                    <div class="text-muted">Belum ada transaksi. <a href="<?php echo e(route('katalog.index')); ?>">Mulai belanja</a></div>
                <?php endif; ?>
            </div></div></div>
            <div class="col-12 col-lg-5"><div class="card"><div class="card-body">
                <h6>Notifikasi terbaru</h6>
                <?php $__empty_1 = true; $__currentLoopData = $notif; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="border-bottom py-2"><strong><?php echo e($n->judul); ?></strong><div class="text-small"><?php echo e($n->isi); ?></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="text-muted">Belum ada notifikasi.</div><?php endif; ?>
                <a href="<?php echo e(route('notifikasi.index')); ?>" class="text-small">Semua notifikasi →</a>
            </div></div></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/dashboard/user.blade.php ENDPATH**/ ?>
<?php $__env->startSection('title', 'Riwayat Transaksi'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Riwayat Transaksi', 'sub' => 'Pantau pembelian, penjualan, tukar tambah, dan sewa secara real-time.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Saldo SirkulaPay</div><div class="fs-5 fw-bold text-primary"><?php echo e(Fmt::rp($saldo)); ?></div><a href="<?php echo e(route('dompet.index')); ?>" class="text-small">Tarik dana →</a></div></div></div>
            <div class="col-6 col-md-3"><div class="card"><div class="card-body"><div class="text-muted text-small">Total pendapatan penjualan</div><div class="fs-5 fw-bold"><?php echo e(Fmt::rp($totalJual)); ?></div></div></div></div>
        </div>

        <ul class="nav tab-sirkula mb-3 gap-1">
            <li class="nav-item"><a class="nav-link <?php echo e($peran === 'beli' ? 'active' : ''); ?>" href="<?php echo e(route('pesanan.index', ['peran' => 'beli'])); ?>">Pembelian Saya</a></li>
            <li class="nav-item"><a class="nav-link <?php echo e($peran === 'jual' ? 'active' : ''); ?>" href="<?php echo e(route('pesanan.index', ['peran' => 'jual'])); ?>">Penjualan Saya</a></li>
        </ul>
        <form method="GET" class="row g-2 mb-3">
            <input type="hidden" name="peran" value="<?php echo e($peran); ?>">
            <div class="col-6 col-md-3">
                <select name="tipe" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua layanan</option>
                    <?php $__currentLoopData = ['PRELOVED', 'TUKAR_TAMBAH', 'SEWA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($t); ?>" <?php if($tipe === $t): echo 'selected'; endif; ?>><?php echo e(Fmt::tipe($t)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    <?php $__currentLoopData = ['MENUNGGU_PEMBAYARAN', 'DIBAYAR', 'MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN', 'SELESAI', 'DIBATALKAN', 'SENGKETA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if($status === $s): echo 'selected'; endif; ?>><?php echo e(Fmt::label($s)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
        </form>

        <?php $__empty_1 = true; $__currentLoopData = $pesanan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center">
                <img src="<?php echo e(Fmt::gambar($p->gambar_utama)); ?>" style="width: 72px; height: 72px; object-fit: cover;" class="rounded" alt="">
                <div class="flex-grow-1">
                    <div class="text-small text-muted"><?php echo e(Fmt::tipe($p->tipe_layanan)); ?> · <?php echo e($p->kode_order); ?> · <?php echo e(Fmt::tgl($p->created_at)); ?></div>
                    <a href="<?php echo e(route('pesanan.show', $p->order_id)); ?>" class="heading"><?php echo e($p->judul_barang); ?><?php if($p->jumlah_item > 1): ?> +<?php echo e($p->jumlah_item - 1); ?> lainnya <?php endif; ?></a>
                    <div class="text-small"><?php echo e($peran === 'beli' ? 'Penjual: ' . $p->nama_penjual : 'Pembeli: ' . $p->nama_pembeli); ?></div>
                </div>
                <div class="text-end">
                    <?php echo Fmt::badge($p->status); ?>

                    <div class="fw-bold mt-1"><?php echo e(Fmt::rp($peran === 'beli' ? $p->total_bayar : $p->subtotal - $p->potongan_tukar_tambah)); ?></div>
                    <div class="mt-1">
                        <?php if($peran === 'beli' && $p->status === 'MENUNGGU_PEMBAYARAN'): ?><a href="<?php echo e(route('pesanan.bayar', $p->order_id)); ?>" class="btn btn-sm btn-primary">Bayar</a><?php endif; ?>
                        <a href="<?php echo e(route('pesanan.show', $p->order_id)); ?>" class="btn btn-sm btn-outline-primary">Detail</a>
                    </div>
                </div>
            </div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="card"><div class="card-body text-center text-muted py-5">Belum ada transaksi.</div></div>
        <?php endif; ?>
        <?php echo e($pesanan->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/pesanan/index.blade.php ENDPATH**/ ?>
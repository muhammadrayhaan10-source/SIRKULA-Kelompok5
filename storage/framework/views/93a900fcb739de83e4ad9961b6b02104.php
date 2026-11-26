<?php $__env->startSection('title', 'Semua Transaksi'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Semua Transaksi'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="GET" class="row g-2 mb-3"><div class="col-12 col-md-4"><input name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Kode / barang"></div>
            <div class="col-6 col-md-3"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">Semua status</option><?php $__currentLoopData = ['MENUNGGU_PEMBAYARAN', 'DIBAYAR', 'MENUNGGU_SERAH_TERIMA', 'DIPERIKSA', 'BERJALAN', 'SELESAI', 'DIBATALKAN', 'SENGKETA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($s); ?>" <?php if($status === $s): echo 'selected'; endif; ?>><?php echo e(Fmt::label($s)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div class="col-6 col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Kode</th><th>Barang</th><th>Layanan</th><th>Pembeli</th><th>Penjual</th><th>Status</th><th class="text-end">Total</th><th>Tanggal</th></tr></thead><tbody>
            <?php $__currentLoopData = $pesanan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($o->kode_order); ?></td><td><?php echo e(\Illuminate\Support\Str::limit($o->judul_barang, 30)); ?></td><td><?php echo e(Fmt::tipe($o->tipe_layanan)); ?></td><td><?php echo e($o->nama_pembeli); ?></td><td><?php echo e($o->nama_penjual); ?></td><td><?php echo Fmt::badge($o->status); ?></td><td class="text-end"><?php echo e(Fmt::rp($o->total_bayar)); ?></td><td><?php echo e(Fmt::tgl($o->created_at)); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody></table></div></div>
        <div class="mt-3"><?php echo e($pesanan->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/pesanan.blade.php ENDPATH**/ ?>
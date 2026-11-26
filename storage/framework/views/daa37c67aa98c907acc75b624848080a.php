<?php $__env->startSection('title', 'Penarikan Dana'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Penarikan Dana'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <ul class="nav tab-sirkula mb-3 gap-1"><?php $__currentLoopData = ['DIPROSES', 'BERHASIL', 'GAGAL', 'DIBATALKAN', 'SEMUA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li class="nav-item"><a class="nav-link <?php echo e($status === $s ? 'active' : ''); ?>" href="<?php echo e(route('admin.penarikan.index', ['status' => $s])); ?>"><?php echo e(Fmt::label($s)); ?></a></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>#</th><th>Pengguna</th><th>Tujuan</th><th class="text-end">Jumlah</th><th class="text-end">Biaya</th><th>Status</th><th>Diminta</th><th></th></tr></thead><tbody>
            <?php $__empty_1 = true; $__currentLoopData = $penarikan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><?php echo e($w->withdraw_id); ?></td><td><?php echo e($w->nama_user); ?></td><td><?php echo e($w->provider); ?> <?php echo e($w->nomor_ewallet); ?><div class="text-small text-muted">a.n. <?php echo e($w->atas_nama); ?></div></td><td class="text-end"><?php echo e(Fmt::rp($w->jumlah)); ?></td><td class="text-end"><?php echo e(Fmt::rp($w->biaya_admin)); ?></td><td><?php echo Fmt::badge($w->status); ?></td><td><?php echo e(Fmt::tglJam($w->diminta_at)); ?></td>
                    <td><?php if($w->status === 'DIPROSES'): ?><form action="<?php echo e(route('admin.penarikan.proses', $w->withdraw_id)); ?>" method="POST" class="d-flex gap-1"><?php echo csrf_field(); ?><button name="aksi" value="BERHASIL" class="btn btn-sm btn-primary">Berhasil</button><button name="aksi" value="GAGAL" class="btn btn-sm btn-outline-danger">Gagal</button></form><?php endif; ?></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="8" class="text-center text-muted py-4">Tidak ada data.</td></tr><?php endif; ?>
        </tbody></table></div></div>
        <div class="mt-3"><?php echo e($penarikan->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/penarikan.blade.php ENDPATH**/ ?>
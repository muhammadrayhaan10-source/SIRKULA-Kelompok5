<?php $__env->startSection('title', 'SafeZone'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Master: SafeZone Verified', 'sub' => 'Titik kumpul aman untuk serah terima barang.', 'action' => '<a href="' . route('admin.safezone.create') . '" class="btn btn-primary">+ Tambah SafeZone</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="GET" class="input-group mb-3" style="max-width: 420px;"><input name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Cari nama / alamat"><button class="btn btn-outline-primary">Cari</button></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Lokasi</th><th>Jenis</th><th>Jam</th><th>Dipakai</th><th>Verifikasi</th><th></th></tr></thead><tbody>
            <?php $__empty_1 = true; $__currentLoopData = $safezone; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $z): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><strong><?php echo e($z->nama_lokasi); ?></strong><div class="text-small text-muted"><?php echo e($z->alamat); ?>, <?php echo e($z->kota); ?></div></td><td><?php echo e(Fmt::label($z->jenis)); ?></td><td><?php echo e(substr((string) $z->jam_buka, 0, 5)); ?>–<?php echo e(substr((string) $z->jam_tutup, 0, 5)); ?></td>
                    <td class="text-small"><?php echo e($z->listings_count); ?> barang · <?php echo e($z->orders_count); ?> pesanan</td>
                    <td><?php echo $z->is_verified ? '<span class="badge bg-success">Ya</span>' : '<span class="badge bg-secondary">Belum</span>'; ?></td>
                    <td class="d-flex gap-1"><a href="<?php echo e(route('admin.safezone.edit', $z->safezone_id)); ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                        <form action="<?php echo e(route('admin.safezone.destroy', $z->safezone_id)); ?>" method="POST" onsubmit="return confirm('Hapus SafeZone ini?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6" class="text-center text-muted py-4">Tidak ada SafeZone.</td></tr><?php endif; ?>
            </tbody></table></div></div>
        <div class="mt-3"><?php echo e($safezone->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/safezone/index.blade.php ENDPATH**/ ?>
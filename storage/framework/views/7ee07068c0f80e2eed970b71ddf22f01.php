<?php $__env->startSection('title', 'Kategori'); ?>
<?php $__env->startSection('content'); ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Master: Kategori Barang', 'sub' => 'Data referensi kategori yang dipakai barang.', 'action' => '<a href="' . route('admin.kategori.create') . '" class="btn btn-primary">+ Tambah Kategori</a>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="GET" class="input-group mb-3" style="max-width: 420px;"><input name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Cari kategori"><button class="btn btn-outline-primary">Cari</button></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>#</th><th>Kategori</th><th>Induk</th><th>Slug</th><th class="text-end">Jumlah barang</th><th></th></tr></thead><tbody>
            <?php $__empty_1 = true; $__currentLoopData = $kategori; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><?php echo e($loop->iteration + ($kategori->currentPage() - 1) * $kategori->perPage()); ?></td><td><?php echo e($k->nama_kategori); ?></td><td><?php echo e($k->parent?->nama_kategori ?? '-'); ?></td><td><?php echo e($k->slug); ?></td><td class="text-end"><?php echo e($k->listings_count); ?></td>
                    <td class="d-flex gap-1"><a href="<?php echo e(route('admin.kategori.edit', $k->category_id)); ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                        <form action="<?php echo e(route('admin.kategori.destroy', $k->category_id)); ?>" method="POST" onsubmit="return confirm('Hapus kategori <?php echo e($k->nama_kategori); ?>?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><tr><td colspan="6" class="text-center text-muted py-4">Tidak ada kategori.</td></tr><?php endif; ?>
            </tbody></table></div></div>
        <div class="mt-3"><?php echo e($kategori->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/kategori/index.blade.php ENDPATH**/ ?>
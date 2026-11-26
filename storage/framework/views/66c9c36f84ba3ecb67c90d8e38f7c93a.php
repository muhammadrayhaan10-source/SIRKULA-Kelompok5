<?php $__env->startSection('title', 'Master: Barang'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Master: Barang', 'sub' => 'Setujui, tolak, atau nonaktifkan listing yang melanggar ketentuan.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="GET" class="row g-2 mb-3"><div class="col-12 col-md-4"><input name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Cari judul"></div>
            <div class="col-6 col-md-3"><select name="status" class="form-select" onchange="this.form.submit()"><option value="">Semua status</option><?php $__currentLoopData = ['DRAFT', 'DIAJUKAN', 'AKTIF', 'TERJUAL', 'DISEWA', 'NONAKTIF', 'DITOLAK']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if($status === $s): echo 'selected'; endif; ?>><?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
            <div class="col-6 col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Barang</th><th>Penjual</th><th>Layanan</th><th>Harga</th><th>Status</th><th></th></tr></thead><tbody>
            <?php $__currentLoopData = $listing; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><td><a href="<?php echo e(route('katalog.show', $l->listing_id)); ?>"><?php echo e(\Illuminate\Support\Str::limit($l->judul, 40)); ?></a></td><td><?php echo e($l->nama_penjual); ?></td><td><?php echo e(Fmt::tipe($l->tipe_layanan)); ?></td><td><?php echo e(Fmt::rp($l->harga_tampil)); ?></td><td><?php echo Fmt::badge($l->status); ?></td>
                    <td><form action="<?php echo e(route('admin.listing.status', $l->listing_id)); ?>" method="POST" class="d-flex gap-1"><?php echo csrf_field(); ?> <?php echo method_field('PATCH'); ?>
                        <button name="status" value="AKTIF" class="btn btn-sm btn-outline-success">Setujui</button><button name="status" value="DITOLAK" class="btn btn-sm btn-outline-danger">Tolak</button><button name="status" value="NONAKTIF" class="btn btn-sm btn-outline-secondary">Nonaktifkan</button></form>
                        <form action="<?php echo e(route('admin.listing.destroy', $l->listing_id)); ?>" method="POST" class="mt-1" onsubmit="return confirm('Hapus listing ini?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </tbody></table></div></div>
        <div class="mt-3"><?php echo e($listing->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/listing.blade.php ENDPATH**/ ?>
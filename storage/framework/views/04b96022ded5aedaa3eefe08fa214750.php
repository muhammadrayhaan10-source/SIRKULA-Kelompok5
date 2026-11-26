<?php $__env->startSection('title', 'Pengguna'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Manajemen Pengguna'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form method="GET" class="input-group mb-3" style="max-width: 420px;"><input name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Cari nama / email"><button class="btn btn-outline-primary">Cari</button></form>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Email</th><th>Kota</th><th>Rating</th><th>Saldo</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
            <?php $__currentLoopData = $user; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $u): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <tr><form action="<?php echo e(route('admin.user.update', $u->user_id)); ?>" method="POST"><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?>
                    <td><?php echo e($u->nama); ?><div class="text-small text-muted"><?php echo e($u->no_whatsapp); ?></div></td><td><?php echo e($u->email); ?></td><td><?php echo e($u->kota); ?></td>
                    <td>★ <?php echo e(number_format($u->rating_rata, 1)); ?> (<?php echo e($u->jumlah_ulasan); ?>)</td><td><?php echo e(Fmt::rp($u->saldo)); ?></td>
                    <td><select name="role_id" class="form-select form-select-sm"><?php $__currentLoopData = $roles; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($r->role_id); ?>" <?php if($u->role_id == $r->role_id): echo 'selected'; endif; ?>><?php echo e($r->nama); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></td>
                    <td><select name="status_akun" class="form-select form-select-sm"><?php $__currentLoopData = ['AKTIF', 'SUSPEND', 'NONAKTIF']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option <?php if($u->status_akun === $s): echo 'selected'; endif; ?>><?php echo e($s); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></td>
                    <td><button class="btn btn-sm btn-primary">Simpan</button></td></form></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody></table></div></div>
        <div class="mt-3"><?php echo e($user->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/user.blade.php ENDPATH**/ ?>
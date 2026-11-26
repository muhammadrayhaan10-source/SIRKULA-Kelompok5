<?php $__env->startSection('title', 'Notifikasi'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Notifikasi', 'action' => '<form action="' . route('notifikasi.baca') . '" method="POST">' . csrf_field() . '<button class="btn btn-outline-primary">Tandai semua dibaca</button></form>'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php $__empty_1 = true; $__currentLoopData = $notif; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="card mb-2 <?php echo e($n->is_dibaca ? '' : 'border-primary'); ?>"><div class="card-body d-flex justify-content-between gap-3">
                <div><strong><?php echo e($n->judul); ?></strong> <span class="badge bg-light text-dark"><?php echo e(Fmt::label($n->tipe)); ?></span><div><?php echo e($n->isi); ?></div></div>
                <div class="text-small text-muted text-nowrap"><?php echo e(Fmt::tglJam($n->created_at)); ?></div>
            </div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="card"><div class="card-body text-center text-muted py-5">Belum ada notifikasi.</div></div>
        <?php endif; ?>
        <?php echo e($notif->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/notifikasi/index.blade.php ENDPATH**/ ?>
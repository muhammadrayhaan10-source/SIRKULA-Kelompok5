<div class="page-title-container">
    <div class="row">
        <div class="col-12 col-sm-7">
            <h1 class="mb-0 pb-0 display-4" id="title"><?php echo e($title); ?></h1>
            <?php if(isset($sub)): ?>
                <div class="text-muted mt-1"><?php echo e($sub); ?></div>
            <?php endif; ?>
        </div>
        <?php if(isset($action)): ?>
            <div class="col-12 col-sm-5 d-flex align-items-start justify-content-end gap-2 mt-2 mt-sm-0">
                <?php echo $action; ?>

            </div>
        <?php endif; ?>
    </div>
</div>
<?php echo $__env->make('layouts.partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
<?php /**PATH C:\laragon\www\sirkula\resources\views/layouts/partials/page-title.blade.php ENDPATH**/ ?>
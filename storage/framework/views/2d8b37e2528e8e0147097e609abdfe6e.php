<!DOCTYPE html>
<html lang="id" data-footer="true" data-color="light-green">

<?php echo $__env->make('layouts.head', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

<body>
    <div id="root">
        <?php echo $__env->make('layouts.navbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <main>
            <?php echo $__env->yieldContent('content'); ?>
        </main>
        <!-- Layout Footer Start -->
        <?php echo $__env->make('layouts.footer', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <!-- Layout Footer End -->
    </div>

    <!-- Theme Settings Modal Start -->
    <?php echo $__env->make('layouts.theme-settings', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <!-- Theme Settings Modal End -->
    
    <!-- Niches Modal Start -->

    <!-- Niches Modal End -->

    <!-- Theme Settings & Niches Buttons Start -->
    <?php echo $__env->make('layouts.theme-modals', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <!-- Theme Settings & Niches Buttons End -->

    <!-- Search Modal Start -->
   
    <!-- Search Modal End -->

    <?php echo $__env->yieldPushContent('modals'); ?>

    <!-- Vendor Scripts Start -->
    <?php echo $__env->make('layouts.scripts', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <!-- Page Specific Scripts End -->
</body>

</html><?php /**PATH C:\laragon\www\sirkula\resources\views/layouts/app.blade.php ENDPATH**/ ?>
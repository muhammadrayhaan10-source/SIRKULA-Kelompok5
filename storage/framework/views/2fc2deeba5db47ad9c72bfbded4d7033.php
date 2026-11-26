<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
    <title>SIRKULA | Masuk</title>
    <meta name="description" content="Login Page" />
    <!-- Favicon Tags Start -->
    <link rel="apple-touch-icon-precomposed" sizes="57x57" href="<?php echo e(asset('img/favicon/apple-touch-icon-57x57.png')); ?>" />
    <link rel="apple-touch-icon-precomposed" sizes="114x114" href="<?php echo e(asset('img/favicon/apple-touch-icon-114x114.png')); ?>" />
    <link rel="apple-touch-icon-precomposed" sizes="72x72" href="<?php echo e(asset('img/favicon/apple-touch-icon-72x72.png')); ?>" />
    <link rel="apple-touch-icon-precomposed" sizes="144x144" href="<?php echo e(asset('img/favicon/apple-touch-icon-144x144.png')); ?>" />
    <link rel="apple-touch-icon-precomposed" sizes="60x60" href="<?php echo e(asset('img/favicon/apple-touch-icon-60x60.png')); ?>" />
    <link rel="apple-touch-icon-precomposed" sizes="120x120" href="<?php echo e(asset('img/favicon/apple-touch-icon-120x120.png')); ?>" />
    <link rel="apple-touch-icon-precomposed" sizes="76x76" href="<?php echo e(asset('img/favicon/apple-touch-icon-76x76.png')); ?>" />
    <link rel="apple-touch-icon-precomposed" sizes="152x152" href="<?php echo e(asset('img/favicon/apple-touch-icon-152x152.png')); ?>" />
    <link rel="icon" type="image/png" href="<?php echo e(asset('img/favicon/favicon-196x196.png')); ?>" sizes="196x196" />
    <link rel="icon" type="image/png" href="<?php echo e(asset('img/favicon/favicon-96x96.png')); ?>" sizes="96x96" />
    <link rel="icon" type="image/png" href="<?php echo e(asset('img/favicon/favicon-32x32.png')); ?>" sizes="32x32" />
    <link rel="icon" type="image/png" href="<?php echo e(asset('img/favicon/favicon-16x16.png')); ?>" sizes="16x16" />
    <link rel="icon" type="image/png" href="<?php echo e(asset('img/favicon/favicon-128.png')); ?>" sizes="128x128" />
    <meta name="application-name" content="&nbsp;" />
    <meta name="msapplication-TileColor" content="#FFFFFF" />
    <meta name="msapplication-TileImage" content="<?php echo e(asset('img/favicon/mstile-144x144.png')); ?>" />
    <meta name="msapplication-square70x70logo" content="<?php echo e(asset('img/favicon/mstile-70x70.png')); ?>" />
    <meta name="msapplication-square150x150logo" content="<?php echo e(asset('img/favicon/mstile-150x150.png')); ?>" />
    <meta name="msapplication-wide310x150logo" content="<?php echo e(asset('img/favicon/mstile-310x150.png')); ?>" />
    <meta name="msapplication-square310x310logo" content="<?php echo e(asset('img/favicon/mstile-310x310.png')); ?>" />
    <!-- Favicon Tags End -->
    <!-- Font Tags Start -->
    <link rel="preconnect" href="https://fonts.gstatic.com" />
    <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@300;400;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="<?php echo e(asset('font/CS-Interface/style.css')); ?>" />
    <!-- Font Tags End -->
    <!-- Vendor Styles Start -->
    <link rel="stylesheet" href="css/vendor/bootstrap.min.css" />
    <link rel="stylesheet" href="css/vendor/OverlayScrollbars.min.css" />

    <!-- Vendor Styles End -->
    <!-- Template Base Styles Start -->
    <link rel="stylesheet" href="css/styles.css" />
    <!-- Template Base Styles End -->

    <link rel="stylesheet" href="css/main.css" />
    <script src="js/base/loader.js"></script>
      <link rel="stylesheet" href="<?php echo e(asset('css/sirkula.css')); ?>" />
  </head>

  <body class="h-100">

    <?php echo $__env->yieldContent('content'); ?>

    <!-- Vendor Scripts Start -->
    <script src="js/vendor/jquery-3.5.1.min.js"></script>
    <script src="js/vendor/bootstrap.bundle.min.js"></script>
    <script src="js/vendor/OverlayScrollbars.min.js"></script>
    <script src="js/vendor/autoComplete.min.js"></script>
    <script src="js/vendor/clamp.min.js"></script>

    <script src="icon/acorn-icons.js"></script>
    <script src="icon/acorn-icons-interface.js"></script>

    <script src="js/vendor/jquery.validate/jquery.validate.min.js"></script>

    <script src="js/vendor/jquery.validate/additional-methods.min.js"></script>

    <!-- Vendor Scripts End -->

    <!-- Template Base Scripts Start -->
    <script src="js/base/helpers.js"></script>
    <script src="js/base/globals.js"></script>
    <script src="js/base/nav.js"></script>
    <script src="js/base/search.js"></script>
    <script src="js/base/settings.js"></script>
    <!-- Template Base Scripts End -->
    <!-- Page Specific Scripts Start -->

    <script src="js/pages/auth.login.js"></script>

    <script src="js/common.js"></script>
    <script src="js/scripts.js"></script>
    <!-- Page Specific Scripts End -->
  </body>
</html>
<?php /**PATH C:\laragon\www\sirkula\resources\views/layouts/auth/login.blade.php ENDPATH**/ ?>
<?php $__env->startSection('content'); ?>
    <div id="root" class="h-100">
        <div class="fixed-background"></div>
        <div class="container-fluid p-0 h-100 position-relative">
            <div class="row g-0 h-100">
                <!-- Left Side Start -->
                <div class="offset-0 col-12 d-none d-lg-flex offset-md-1 col-lg h-lg-100">
                    <div class="min-h-100 d-flex align-items-center">
                        <div class="w-100 w-lg-85 w-xxl-75">
                            <img src="<?php echo e(asset('img/sirkula/logo.svg')); ?>" alt="SIRKULA" style="height: 96px;" class="mb-4" />
                            <h2 class="text-white fw-bold mb-3">Sirkulasi Barang Hemat &amp; Cerdas</h2>
                            <p class="text-white lh-lg mb-4" style="opacity: .92;">
                                Jual-beli preloved terverifikasi, tukar tambah, dan sewa perlengkapan hobi antar-komunitas
                                dalam satu aplikasi. Uang Anda ditahan aman di <strong>SirkulaPay Escrow</strong> dan serah
                                terima dilakukan di <strong>SafeZone Verified</strong>.
                            </p>
                            <span class="badge bg-white text-primary me-2">Preloved</span>
                            <span class="badge bg-white text-primary me-2">Tukar Tambah</span>
                            <span class="badge bg-white text-primary">Sewa Barang</span>
                        </div>
                    </div>
                </div>
                <!-- Left Side End -->

                <!-- Right Side Start -->
                <div class="col-12 col-lg-auto h-100 pb-4 px-4 pt-0 p-lg-0">
                    <div class="sw-lg-70 min-h-100 bg-foreground d-flex justify-content-center align-items-center shadow-deep py-5 full-page-content-right-border">
                        <div class="sw-lg-50 px-5">
                            <div class="mb-4">
                                <h2 class="cta-1 mb-0 text-primary">Selamat datang,</h2>
                                <h2 class="cta-1 text-primary">ayo mulai bersirkulasi!</h2>
                            </div>
                            <?php echo $__env->make('layouts.partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <p class="h6 mb-4">
                                Belum punya akun? <a href="<?php echo e(route('register')); ?>">Daftar gratis</a>.
                            </p>
                            <form action="<?php echo e(route('login.store')); ?>" method="POST" class="tooltip-end-bottom" novalidate>
                                <?php echo csrf_field(); ?>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="email"></i>
                                    <input class="form-control" type="email" placeholder="Email" name="email" value="<?php echo e(old('email')); ?>" autofocus />
                                </div>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="lock-off"></i>
                                    <input class="form-control" name="password" type="password" placeholder="Kata sandi (min. 8 karakter)" />
                                </div>
                                <div class="form-check mb-3">
                                    <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1" />
                                    <label class="form-check-label" for="remember">Ingat saya di perangkat ini</label>
                                </div>
                                <button type="submit" class="btn btn-lg btn-primary w-100">Masuk Sekarang</button>
                            </form>
                            <p class="text-muted text-small mt-4 mb-0">
                                Dengan masuk, Anda menyetujui Syarat Ketentuan serta Kebijakan Privasi Komunitas SIRKULA.
                            </p>
                        </div>
                    </div>
                </div>
                <!-- Right Side End -->
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth.login', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/auth/login.blade.php ENDPATH**/ ?>
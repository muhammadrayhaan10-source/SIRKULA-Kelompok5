<?php $__env->startSection('content'); ?>
    <div id="root" class="h-100">
        <div class="fixed-background"></div>
        <div class="container-fluid p-0 h-100 position-relative">
            <div class="row g-0 h-100">
                <div class="offset-0 col-12 d-none d-lg-flex offset-md-1 col-lg h-lg-100">
                    <div class="min-h-100 d-flex align-items-center">
                        <div class="w-100 w-lg-85 w-xxl-75">
                            <img src="<?php echo e(asset('img/sirkula/logo.svg')); ?>" alt="SIRKULA" style="height: 96px;" class="mb-4" />
                            <h2 class="text-white fw-bold mb-3">Daftar gratis dalam 1 menit</h2>
                            <p class="text-white lh-lg" style="opacity: .92;">
                                Satu akun untuk membeli preloved, tukar tambah, menyewa, dan menjual barang di komunitasmu.
                                Akun diverifikasi lewat kode OTP yang dikirim ke email.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-lg-auto h-100 pb-4 px-4 pt-0 p-lg-0">
                    <div class="sw-lg-70 min-h-100 bg-foreground d-flex justify-content-center align-items-center shadow-deep py-5 full-page-content-right-border">
                        <div class="sw-lg-50 px-5">
                            <div class="mb-4">
                                <h2 class="cta-1 mb-0 text-primary">Daftar Akun SIRKULA</h2>
                                <p class="h6 mt-2">Sudah punya akun? <a href="<?php echo e(route('login')); ?>">Masuk di sini</a>.</p>
                            </div>
                            <?php echo $__env->make('layouts.partials.flash', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
                            <form action="<?php echo e(route('register.store')); ?>" method="POST" class="tooltip-end-bottom" novalidate>
                                <?php echo csrf_field(); ?>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="user"></i>
                                    <input type="text" class="form-control" placeholder="Nama lengkap (sesuai KTP)" name="nama" value="<?php echo e(old('nama')); ?>" />
                                </div>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="email"></i>
                                    <input type="email" class="form-control" placeholder="Email" name="email" value="<?php echo e(old('email')); ?>" />
                                </div>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="phone"></i>
                                    <input type="text" class="form-control" placeholder="Nomor WhatsApp aktif (0812...)" name="no_whatsapp" value="<?php echo e(old('no_whatsapp')); ?>" />
                                </div>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="pin"></i>
                                    <input type="text" class="form-control" placeholder="Kota / wilayah komunitas" name="kota" value="<?php echo e(old('kota', 'Surabaya')); ?>" />
                                </div>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="lock-on"></i>
                                    <input class="form-control" name="password" type="password" placeholder="Kata sandi (min. 8 karakter)" />
                                </div>
                                <div class="mb-3 filled form-group tooltip-end-top">
                                    <i data-acorn-icon="lock-on"></i>
                                    <input class="form-control" name="password_confirmation" type="password" placeholder="Konfirmasi kata sandi" />
                                </div>
                                <div class="form-check mb-3">
                                    <input type="checkbox" class="form-check-input" id="setuju" name="setuju" value="1" <?php if(old('setuju')): echo 'checked'; endif; ?> />
                                    <label class="form-check-label" for="setuju">
                                        Saya menyetujui Syarat &amp; Ketentuan Komunitas serta Kebijakan Privasi SIRKULA.
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-lg btn-primary w-100">Daftar Akun Sekarang</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.auth.register', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/auth/register.blade.php ENDPATH**/ ?>
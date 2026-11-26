<div id="nav" class="nav-container d-flex">
    <div class="nav-content d-flex">
        <!-- Logo Start -->
        <div class="logo position-relative">
            <a href="<?php echo e(auth()->check() ? route(auth()->user()->homeRoute()) : route('katalog.index')); ?>" class="d-flex align-items-center h-100">
                <img src="<?php echo e(asset('img/sirkula/logo.svg')); ?>" alt="SIRKULA" style="height: 34px; width: auto;" />
                <span class="fw-bold text-primary ms-2 d-none d-md-inline" style="letter-spacing: .5px;">SIRKULA</span>
            </a>
        </div>
        <!-- Logo End -->

        <?php if(auth()->guard()->check()): ?>
        <!-- User Menu Start -->
        <div class="user-container d-flex">
            <a href="#" class="d-flex user position-relative" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <img class="profile" alt="profile" src="<?php echo e(auth()->user()->foto_profil ? asset(auth()->user()->foto_profil) : asset('img/profile/profile-9.webp')); ?>" />
                <div class="name"><?php echo e(auth()->user()->nama); ?></div>
            </a>
            <div class="dropdown-menu dropdown-menu-end user-menu wide">
                <div class="row mb-3 ms-0 me-0">
                    <div class="col-12 ps-1 mb-2">
                        <div class="text-extra-small text-primary">AKUN &middot; <?php echo e(auth()->user()->role->nama); ?></div>
                    </div>
                    <div class="col-6 ps-1 pe-1">
                        <ul class="list-unstyled">
                            <li><a href="<?php echo e(route('profil.saya')); ?>">Profil Saya</a></li>
                            <?php if(auth()->user()->isUser()): ?>
                                <li><a href="<?php echo e(route('dompet.index')); ?>">Dompet SirkulaPay</a></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="col-6 pe-1 ps-1">
                        <ul class="list-unstyled">
                            <li><a href="<?php echo e(route('tiket.index')); ?>">Pusat Bantuan</a></li>
                            <li><a href="<?php echo e(route('notifikasi.index')); ?>">Notifikasi</a></li>
                        </ul>
                    </div>
                </div>
                <div class="row mb-1 ms-0 me-0">
                    <div class="col-12 p-1 mb-3 pt-3"><div class="separator-light"></div></div>
                    <div class="col-12 ps-1 pe-1">
                        <form action="<?php echo e(route('logout')); ?>" method="POST" class="d-inline-flex align-items-center">
                            <?php echo csrf_field(); ?>
                            <i data-acorn-icon="logout" class="me-2" data-acorn-size="17"></i>
                            <button type="submit" class="align-middle border-0 bg-transparent p-0 shadow-none focus:outline-none text-reset">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- User Menu End -->

        <?php else: ?>
        <!-- Guest Start -->
        <div class="user-container d-flex align-items-center gap-2">
            <a href="<?php echo e(route('login')); ?>" class="btn btn-sm btn-outline-primary">Masuk</a>
            <a href="<?php echo e(route('register')); ?>" class="btn btn-sm btn-primary">Daftar</a>
        </div>
        <!-- Guest End -->
        <?php endif; ?>

        <!-- Icons Menu Start -->
        <ul class="list-unstyled list-inline text-center menu-icons">
            <?php if(auth()->check() && auth()->user()->isUser()): ?>
                <li class="list-inline-item">
                    <a href="<?php echo e(route('keranjang.index')); ?>" title="Keranjang">
                        <div class="position-relative d-inline-flex">
                            <i data-acorn-icon="cart" data-acorn-size="18"></i>
                            <?php if($jumlahKeranjang > 0): ?>
                                <span class="badge bg-primary position-absolute top-0 start-100 translate-middle rounded-pill" style="font-size: .6rem;"><?php echo e($jumlahKeranjang); ?></span>
                            <?php endif; ?>
                        </div>
                    </a>
                </li>
            <?php endif; ?>
            <li class="list-inline-item">
                <a href="#" id="pinButton" class="pin-button">
                    <i data-acorn-icon="lock-on" class="unpin" data-acorn-size="18"></i>
                    <i data-acorn-icon="lock-off" class="pin" data-acorn-size="18"></i>
                </a>
            </li>
            <li class="list-inline-item">
                <a href="#" id="colorButton">
                    <i data-acorn-icon="light-on" class="light" data-acorn-size="18"></i>
                    <i data-acorn-icon="light-off" class="dark" data-acorn-size="18"></i>
                </a>
            </li>
            <?php if(auth()->guard()->check()): ?>
            <li class="list-inline-item">
                <a href="<?php echo e(route('notifikasi.index')); ?>" class="notification-button" title="Notifikasi">
                    <div class="position-relative d-inline-flex">
                        <i data-acorn-icon="bell" data-acorn-size="18"></i>
                        <?php if($notifBaru > 0): ?>
                            <span class="position-absolute notification-dot rounded-xl"></span>
                        <?php endif; ?>
                    </div>
                </a>
            </li>
            <?php endif; ?>
        </ul>
        <!-- Icons Menu End -->

        <!-- Menu Start -->
        <div class="menu-container flex-grow-1">
            <ul id="menu" class="menu">
                <?php echo $__env->make('layouts.partials.menu-role', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </ul>
        </div>
        <!-- Menu End -->

        <!-- Mobile Buttons Start -->
        <div class="mobile-buttons-container">
            <a href="#" id="mobileMenuButton" class="menu-button"><i data-acorn-icon="menu"></i></a>
        </div>
        <!-- Mobile Buttons End -->
    </div>
    <div class="nav-shadow"></div>
</div>
<?php /**PATH C:\laragon\www\sirkula\resources\views/layouts/navbar.blade.php ENDPATH**/ ?>
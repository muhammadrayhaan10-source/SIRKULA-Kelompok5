<?php $__env->startSection('title', 'Katalog'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', [
            'title' => $tipe ? Fmt::tipe($tipe) : 'Katalog SIRKULA',
            'sub' => 'Sirkulasi barang hemat & cerdas: preloved, tukar tambah, dan sewa antar-komunitas.',
            'action' => (auth()->check() && auth()->user()->isUser()) ? '<a href="' . route('listing.create', ['tipe' => $tipe ?? 'PRELOVED']) . '" class="btn btn-primary">+ Pasang Listing</a>' : '',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <ul class="nav tab-sirkula mb-4 gap-1">
            <li class="nav-item"><a class="nav-link <?php echo e(!$tipe ? 'active' : ''); ?>" href="<?php echo e(route('katalog.index', array_filter(['q' => $q, 'kategori' => $kategori]))); ?>">Semua</a></li>
            <?php $__currentLoopData = ['PRELOVED' => 'Preloved', 'TUKAR_TAMBAH' => 'Tukar Tambah', 'SEWA' => 'Sewa Barang']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $nama): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li class="nav-item"><a class="nav-link <?php echo e($tipe === $k ? 'active' : ''); ?>" href="<?php echo e(route('katalog.index', array_filter(['tipe' => $k, 'q' => $q, 'kategori' => $kategori]))); ?>"><?php echo e($nama); ?></a></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>

        <form method="GET" class="row g-2 mb-4">
            <?php if($tipe): ?><input type="hidden" name="tipe" value="<?php echo e($tipe); ?>"><?php endif; ?>
            <div class="col-12 col-md-5"><input type="text" name="q" value="<?php echo e($q); ?>" class="form-control" placeholder="Cari kamera, tukar laptop, tenda..."></div>
            <div class="col-6 col-md-3">
                <select name="kategori" class="form-select">
                    <option value="">Semua kategori</option>
                    <?php $__currentLoopData = $kategoriList; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($k->slug); ?>" <?php if($kategori === $k->slug): echo 'selected'; endif; ?>><?php echo e($k->nama_kategori); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="urut" class="form-select">
                    <?php $__currentLoopData = ['terbaru' => 'Terbaru', 'termurah' => 'Termurah', 'termahal' => 'Termahal', 'populer' => 'Terpopuler']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $n): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <option value="<?php echo e($k); ?>" <?php if($urut === $k): echo 'selected'; endif; ?>><?php echo e($n); ?></option>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </select>
            </div>
            <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100">Cari</button></div>
        </form>

        <div class="row g-3">
            <?php $__empty_1 = true; $__currentLoopData = $listing; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $l): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <div class="col-6 col-md-4 col-xl-3"><?php echo $__env->make('layouts.partials.listing-card', ['l' => $l], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">Belum ada barang yang cocok dengan pencarianmu.</div></div></div>
            <?php endif; ?>
        </div>
        <div class="mt-4"><?php echo e($listing->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/katalog/index.blade.php ENDPATH**/ ?>
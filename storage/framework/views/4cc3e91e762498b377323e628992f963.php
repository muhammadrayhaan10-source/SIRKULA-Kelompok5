<?php $__env->startSection('title', 'Pengajuan Listing'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Transaksi: Pengajuan Listing', 'sub' => 'Pengguna (Role 2) mengajukan, admin (Role 1) menyetujui atau menolak.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <ul class="nav tab-sirkula mb-3 gap-1"><?php $__currentLoopData = ['MENUNGGU', 'DISETUJUI', 'DITOLAK', 'SEMUA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li class="nav-item"><a class="nav-link <?php echo e($status === $s ? 'active' : ''); ?>" href="<?php echo e(route('admin.pengajuan.index', ['status' => $s])); ?>"><?php echo e(Fmt::label($s)); ?></a></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></ul>
        <?php $__empty_1 = true; $__currentLoopData = $pengajuan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <div class="card mb-3"><div class="card-body d-flex flex-wrap gap-3">
                <img src="<?php echo e(Fmt::gambar($p->listing->gambar_utama)); ?>" style="width: 90px; height: 90px; object-fit: cover;" class="rounded" alt="">
                <div class="flex-grow-1">
                    <a href="<?php echo e(route('katalog.show', $p->listing_id)); ?>" class="heading"><?php echo e($p->listing->judul); ?></a> <?php echo Fmt::badge($p->status); ?>

                    <div class="text-small text-muted"><?php echo e(Fmt::tipe($p->listing->tipe_layanan)); ?> · <?php echo e($p->listing->nama_kategori); ?> · <?php echo e(Fmt::rp($p->listing->harga_tampil)); ?> · diajukan <?php echo e($p->pengaju->nama); ?>, <?php echo e(Fmt::tglJam($p->created_at)); ?></div>
                    <div class="text-small"><?php echo e(\Illuminate\Support\Str::limit($p->listing->deskripsi, 160)); ?></div>
                    <?php if($p->status !== 'MENUNGGU'): ?><div class="text-small mt-1">Ditinjau <?php echo e($p->peninjau?->nama); ?> · <?php echo e(Fmt::tglJam($p->ditinjau_at)); ?><?php if($p->catatan_admin): ?> · <?php echo e($p->catatan_admin); ?><?php endif; ?></div><?php endif; ?>
                </div>
                <?php if($p->status === 'MENUNGGU'): ?>
                    <form action="<?php echo e(route('admin.pengajuan.tinjau', $p->pengajuan_id)); ?>" method="POST" style="min-width: 260px;">
                        <?php echo csrf_field(); ?>
                        <input name="catatan_admin" class="form-control form-control-sm mb-2" placeholder="Catatan (wajib bila menolak)">
                        <div class="d-flex gap-2"><button name="keputusan" value="SETUJU" class="btn btn-sm btn-primary flex-fill">Setujui</button><button name="keputusan" value="TOLAK" class="btn btn-sm btn-outline-danger flex-fill">Tolak</button></div>
                    </form>
                <?php endif; ?>
            </div></div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="card"><div class="card-body text-center text-muted py-5">Tidak ada pengajuan.</div></div><?php endif; ?>
        <?php echo e($pengajuan->links()); ?>

    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/pengajuan.blade.php ENDPATH**/ ?>
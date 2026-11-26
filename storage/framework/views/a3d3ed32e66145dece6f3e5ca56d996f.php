<?php $__env->startSection('title', 'Tiket Bantuan'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', [
            'title' => 'Pusat Bantuan', 'sub' => $staf ? 'Antrean tiket pengguna (CS Sirkula).' : 'Laporkan kendala transaksi, misalnya keterlambatan pengembalian barang sewa.',
            'action' => $staf ? '' : '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTiket">+ Buat Tiket</button>',
        ], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <ul class="nav tab-sirkula mb-3 gap-1">
            <li class="nav-item"><a class="nav-link <?php echo e(!$status ? 'active' : ''); ?>" href="<?php echo e(route('tiket.index')); ?>">Semua</a></li>
            <?php $__currentLoopData = ['TERBUKA', 'DIPROSES', 'SELESAI', 'DITUTUP']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $s): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><li class="nav-item"><a class="nav-link <?php echo e($status === $s ? 'active' : ''); ?>" href="<?php echo e(route('tiket.index', ['status' => $s])); ?>"><?php echo e(Fmt::label($s)); ?></a></li><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
        <div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>No. Tiket</th><th>Subjek</th><th>Kategori</th><?php if($staf): ?><th>Pengguna</th><?php endif; ?><th>Prioritas</th><th>Status</th><th>Dibuat</th><th></th></tr></thead>
            <tbody>
            <?php $__empty_1 = true; $__currentLoopData = $tiket; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <tr><td><strong>#<?php echo e($t->nomor_tiket); ?></strong></td><td><?php echo e($t->subjek); ?><?php if($t->kode_order): ?><div class="text-small text-muted"><?php echo e($t->kode_order); ?></div><?php endif; ?></td><td><?php echo e(Fmt::label($t->kategori)); ?></td>
                    <?php if($staf): ?><td><?php echo e($t->nama_user); ?></td><?php endif; ?>
                    <td><?php echo Fmt::badge($t->prioritas); ?></td><td><?php echo Fmt::badge($t->status); ?></td><td><?php echo e(Fmt::tgl($t->created_at)); ?></td>
                    <td><a href="<?php echo e(route('tiket.show', $t->ticket_id)); ?>" class="btn btn-sm btn-outline-primary">Buka</a></td></tr>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">Belum ada tiket.</td></tr>
            <?php endif; ?>
            </tbody></table></div></div>
        <div class="mt-3"><?php echo e($tiket->links()); ?></div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('modals'); ?>
    <?php if (! ($staf)): ?>
    <div class="modal fade" id="modalTiket" tabindex="-1"><div class="modal-dialog"><div class="modal-content">
        <form action="<?php echo e(route('tiket.store')); ?>" method="POST"><?php echo csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title">Buat Tiket Bantuan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">Kategori</label><select name="kategori" class="form-select"><?php $__currentLoopData = ['KENDALA_ESCROW', 'KENDALA_PEMBAYARAN', 'BARANG_TIDAK_SESUAI', 'KETERLAMBATAN_SEWA', 'TUKAR_TAMBAH', 'AKUN', 'LAINNYA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>"><?php echo e(Fmt::label($k)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="mb-2"><label class="form-label">Pesanan terkait (opsional)</label><select name="order_id" class="form-select"><option value="">—</option><?php $__currentLoopData = $pesananSaya; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($o->order_id); ?>"><?php echo e($o->kode_order); ?> · <?php echo e(\Illuminate\Support\Str::limit($o->judul_barang, 30)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="mb-2"><label class="form-label">Subjek</label><input name="subjek" class="form-control" required maxlength="150"></div>
                <div class="mb-2"><label class="form-label">Prioritas</label><select name="prioritas" class="form-select"><option>RENDAH</option><option selected>SEDANG</option><option>TINGGI</option></select></div>
                <div class="mb-2"><label class="form-label">Ceritakan kendala</label><textarea name="deskripsi" rows="4" class="form-control" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Kirim Tiket</button></div>
        </form></div></div></div>
    <?php endif; ?>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/tiket/index.blade.php ENDPATH**/ ?>
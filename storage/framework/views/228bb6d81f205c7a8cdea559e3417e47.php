<?php $__env->startSection('title', 'Voucher'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Voucher Promo'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="row g-4">
            <div class="col-12 col-lg-4"><form action="<?php echo e(route('admin.voucher.store')); ?>" method="POST" class="card"><div class="card-body"><?php echo csrf_field(); ?>
                <h6>Tambah Voucher</h6>
                <input name="kode" class="form-control mb-2" placeholder="KODE" required>
                <input name="deskripsi" class="form-control mb-2" placeholder="Deskripsi">
                <div class="row g-2 mb-2"><div class="col"><select name="tipe_diskon" class="form-select"><option>PERSEN</option><option>NOMINAL</option></select></div><div class="col"><input type="number" name="nilai_diskon" class="form-control" placeholder="Nilai" required></div></div>
                <input type="number" name="maks_diskon" class="form-control mb-2" placeholder="Maks. diskon (opsional)">
                <input type="number" name="min_belanja" class="form-control mb-2" placeholder="Min. belanja" value="0" required>
                <select name="berlaku_untuk" class="form-select mb-2"><?php $__currentLoopData = ['SEMUA', 'PRELOVED', 'TUKAR_TAMBAH', 'SEWA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $b): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option><?php echo e($b); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                <input type="number" name="kuota" class="form-control mb-2" placeholder="Kuota" value="100" required>
                <label class="text-small">Mulai</label><input type="datetime-local" name="mulai_berlaku" class="form-control mb-2" value="<?php echo e(now()->format('Y-m-d\TH:i')); ?>" required>
                <label class="text-small">Berakhir</label><input type="datetime-local" name="akhir_berlaku" class="form-control mb-2" value="<?php echo e(now()->addMonth()->format('Y-m-d\TH:i')); ?>" required>
                <button class="btn btn-primary w-100">Simpan</button></div></form></div>
            <div class="col-12 col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Kode</th><th>Diskon</th><th>Berlaku</th><th>Terpakai</th><th>Status</th><th></th></tr></thead><tbody>
                <?php $__currentLoopData = $voucher; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                    <tr><td><strong><?php echo e($v->kode); ?></strong><div class="text-small text-muted"><?php echo e($v->deskripsi); ?></div></td>
                        <td><?php echo e($v->tipe_diskon === 'PERSEN' ? $v->nilai_diskon + 0 . '%' : Fmt::rp($v->nilai_diskon)); ?><?php if($v->maks_diskon): ?><div class="text-small text-muted">maks <?php echo e(Fmt::rp($v->maks_diskon)); ?></div><?php endif; ?><div class="text-small text-muted">min <?php echo e(Fmt::rp($v->min_belanja)); ?></div></td>
                        <td><?php echo e(Fmt::label($v->berlaku_untuk)); ?><div class="text-small text-muted">s/d <?php echo e(Fmt::tgl($v->akhir_berlaku)); ?></div></td><td><?php echo e($v->terpakai); ?>/<?php echo e($v->kuota); ?></td>
                        <td><?php echo $v->is_aktif ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>'; ?></td>
                        <td class="d-flex gap-1"><form action="<?php echo e(route('admin.voucher.update', $v->voucher_id)); ?>" method="POST"><?php echo csrf_field(); ?> <?php echo method_field('PUT'); ?><input type="hidden" name="toggle" value="1"><button class="btn btn-sm btn-outline-primary"><?php echo e($v->is_aktif ? 'Nonaktifkan' : 'Aktifkan'); ?></button></form>
                            <form action="<?php echo e(route('admin.voucher.destroy', $v->voucher_id)); ?>" method="POST" onsubmit="return confirm('Hapus voucher?')"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-outline-danger">Hapus</button></form></td></tr>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            </tbody></table></div></div></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/voucher.blade.php ENDPATH**/ ?>
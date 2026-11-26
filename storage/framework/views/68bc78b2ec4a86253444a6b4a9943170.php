<?php $__env->startSection('title', 'Dompet SirkulaPay'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Dompet SirkulaPay', 'sub' => 'Saldo pendapatan, refund, dan penarikan ke e-wallet.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="row g-4">
            <div class="col-12 col-lg-4">
                <div class="card mb-4"><div class="card-body">
                    <div class="text-muted">Saldo tersedia</div>
                    <div class="display-6 fw-bold text-primary mb-3"><?php echo e(Fmt::rp($saldo)); ?></div>
                    <form action="<?php echo e(route('dompet.tarik')); ?>" method="POST">
                        <?php echo csrf_field(); ?>
                        <label class="form-label">Tarik ke e-wallet</label>
                        <select name="ewallet_id" class="form-select mb-2" required>
                            <option value="">Pilih rekening</option>
                            <?php $__currentLoopData = $rekening; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($r->ewallet_id); ?>"><?php echo e($r->provider); ?> · <?php echo e($r->nomor_ewallet); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </select>
                        <input type="number" name="jumlah" min="10000" class="form-control mb-1" placeholder="Jumlah (min. Rp10.000)" required>
                        <div class="text-small text-muted mb-2">Biaya admin <?php echo e(Fmt::rp($biayaTarik)); ?> dipotong dari saldo.</div>
                        <button class="btn btn-primary w-100" <?php if($rekening->isEmpty()): echo 'disabled'; endif; ?>>Ajukan Penarikan</button>
                    </form>
                </div></div>

                <div class="card"><div class="card-body">
                    <h6>Rekening E-Wallet</h6>
                    <?php $__currentLoopData = $rekening; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $r): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <div class="d-flex justify-content-between border-bottom py-1 text-small">
                            <span><?php echo e($r->provider); ?> · <?php echo e($r->nomor_ewallet); ?><br><span class="text-muted"><?php echo e($r->atas_nama); ?></span></span>
                            <form action="<?php echo e(route('rekening.destroy', $r->ewallet_id)); ?>" method="POST"><?php echo csrf_field(); ?> <?php echo method_field('DELETE'); ?><button class="btn btn-sm btn-link text-danger">Hapus</button></form>
                        </div>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    <form action="<?php echo e(route('rekening.store')); ?>" method="POST" class="mt-3">
                        <?php echo csrf_field(); ?>
                        <select name="provider" class="form-select mb-2"><?php $__currentLoopData = ['GOPAY', 'OVO', 'DANA', 'SHOPEEPAY', 'LINKAJA']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $p): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option><?php echo e($p); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select>
                        <input name="nomor_ewallet" class="form-control mb-2" placeholder="Nomor e-wallet" required>
                        <input name="atas_nama" class="form-control mb-2" placeholder="Atas nama" required>
                        <button class="btn btn-outline-primary w-100">Tambah Rekening</button>
                    </form>
                </div></div>
            </div>

            <div class="col-12 col-lg-8">
                <div class="card mb-4"><div class="card-body">
                    <h6>Riwayat Penarikan</h6>
                    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                        <thead><tr><th>#</th><th>Tujuan</th><th class="text-end">Jumlah</th><th>Status</th><th>Diminta</th><th></th></tr></thead>
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $penarikan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $w): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr><td><?php echo e($w->withdraw_id); ?></td><td><?php echo e($w->provider); ?> <?php echo e($w->nomor_ewallet); ?></td><td class="text-end"><?php echo e(Fmt::rp($w->jumlah)); ?></td><td><?php echo Fmt::badge($w->status); ?></td><td><?php echo e(Fmt::tglJam($w->diminta_at)); ?></td>
                                <td><?php if($w->status === 'DIPROSES'): ?><form action="<?php echo e(route('dompet.tarik.batal', $w->withdraw_id)); ?>" method="POST"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-danger">Batalkan</button></form><?php endif; ?></td></tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="6" class="text-center text-muted">Belum ada penarikan.</td></tr>
                        <?php endif; ?>
                        </tbody></table></div>
                </div></div>
                <div class="card"><div class="card-body">
                    <h6>Mutasi Saldo</h6>
                    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Waktu</th><th>Jenis</th><th>Keterangan</th><th class="text-end">Jumlah</th><th class="text-end">Saldo</th></tr></thead>
                        <tbody>
                        <?php $__empty_1 = true; $__currentLoopData = $mutasi; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $m): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                            <tr><td><?php echo e(Fmt::tglJam($m->created_at)); ?></td><td><?php echo Fmt::badge($m->tipe); ?></td><td><?php echo e($m->keterangan); ?></td>
                                <td class="text-end <?php echo e($m->arah === 'MASUK' ? 'text-success' : 'text-danger'); ?>"><?php echo e($m->arah === 'MASUK' ? '+' : '−'); ?> <?php echo e(Fmt::rp($m->jumlah)); ?></td><td class="text-end"><?php echo e(Fmt::rp($m->saldo_sesudah)); ?></td></tr>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                            <tr><td colspan="5" class="text-center text-muted">Belum ada mutasi.</td></tr>
                        <?php endif; ?>
                        </tbody></table></div>
                    <?php echo e($mutasi->links()); ?>

                </div></div>
            </div>
        </div>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/dompet/index.blade.php ENDPATH**/ ?>
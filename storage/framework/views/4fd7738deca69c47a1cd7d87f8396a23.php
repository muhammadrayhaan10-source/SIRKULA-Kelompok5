<?php $__env->startSection('title', 'Dashboard Admin'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Dashboard Admin', 'sub' => 'Ringkasan platform SIRKULA'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <div class="row g-3 mb-4">
            <?php $__currentLoopData = [
                ['Pengguna', $stat['user'], ''], ['Listing aktif', $stat['listing'], ''], ['Total pesanan', $stat['order'], ''], ['Pesanan selesai', $stat['selesai'], ''],
                ['Nilai transaksi (GMV)', Fmt::rp($stat['gmv']), ''], ['Pendapatan platform', Fmt::rp($stat['pendapatan']), 'text-primary'], ['Dana di escrow', Fmt::rp($stat['escrow']), ''],
                ['Pengajuan listing', $stat['pengajuan'], $stat['pengajuan'] ? 'text-warning' : ''], ['Tiket terbuka', $stat['tiket'], $stat['tiket'] ? 'text-warning' : ''], ['Penarikan menunggu', $stat['penarikan'], $stat['penarikan'] ? 'text-warning' : ''], ['Sengketa', $stat['sengketa'], $stat['sengketa'] ? 'text-danger' : ''],
            ]; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as [$l, $v, $c]): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <div class="col-6 col-md-4 col-xl"><div class="card h-100"><div class="card-body"><div class="text-muted text-small"><?php echo e($l); ?></div><div class="fs-5 fw-bold <?php echo e($c); ?>"><?php echo e($v); ?></div></div></div></div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </div>
        <div class="row g-4">
            <div class="col-12 col-lg-7"><div class="card h-100"><div class="card-body"><h6>Nilai transaksi selesai per bulan</h6><div style="height: 260px;"><canvas id="chartBulanan"></canvas></div></div></div></div>
            <div class="col-12 col-lg-5"><div class="card h-100"><div class="card-body"><h6>Listing aktif per layanan</h6><div style="height: 260px;"><canvas id="chartLayanan"></canvas></div></div></div></div>
            <div class="col-12 col-lg-7"><div class="card"><div class="card-body"><h6>Transaksi terbaru</h6>
                <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Kode</th><th>Barang</th><th>Layanan</th><th>Status</th><th class="text-end">Total</th></tr></thead><tbody>
                <?php $__currentLoopData = $terbaru; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $o): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><tr><td><?php echo e($o->kode_order); ?></td><td><?php echo e(\Illuminate\Support\Str::limit($o->judul_barang, 32)); ?></td><td><?php echo e(Fmt::tipe($o->tipe_layanan)); ?></td><td><?php echo Fmt::badge($o->status); ?></td><td class="text-end"><?php echo e(Fmt::rp($o->total_bayar)); ?></td></tr><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                </tbody></table></div></div></div></div>
            <div class="col-12 col-lg-5"><div class="card"><div class="card-body"><h6>Tiket aktif</h6>
                <?php $__empty_1 = true; $__currentLoopData = $tiketBaru; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?><div class="border-bottom py-1"><a href="<?php echo e(route('tiket.show', $t->ticket_id)); ?>">#<?php echo e($t->nomor_tiket); ?></a> <?php echo Fmt::badge($t->prioritas); ?><div class="text-small text-muted"><?php echo e($t->subjek); ?></div></div><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?><div class="text-muted">Tidak ada tiket aktif.</div><?php endif; ?>
            </div></div></div>
        </div>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
    new Chart(document.getElementById('chartBulanan'), {type: 'bar', data: {labels: <?php echo json_encode($bulanan->keys(), 15, 512) ?>, datasets: [{label: 'Rp', data: <?php echo json_encode($bulanan->values(), 15, 512) ?>, backgroundColor: '#10b981'}]}, options: {maintainAspectRatio: false, legend: {display: false}}});
    new Chart(document.getElementById('chartLayanan'), {type: 'doughnut', data: {labels: <?php echo json_encode($perLayanan->keys(), 15, 512) ?>, datasets: [{data: <?php echo json_encode($perLayanan->values(), 15, 512) ?>, backgroundColor: ['#10b981', '#f59e0b', '#38bdf8']}]}, options: {maintainAspectRatio: false}});
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/admin/dashboard.blade.php ENDPATH**/ ?>
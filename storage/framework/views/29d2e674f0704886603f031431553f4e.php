<?php $__env->startSection('title', 'Ruang Diskusi'); ?>
<?php $__env->startSection('content'); ?>
    <?php use App\Support\Fmt; ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => 'Ruang Diskusi & Chat', 'sub' => 'Negosiasi dan koordinasi langsung dengan pembeli / penjual.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <?php if($tiketAktif): ?>
            <h6 class="text-muted">Pesan Tersemat (Resmi)</h6>
            <a href="<?php echo e(route('tiket.show', $tiketAktif->ticket_id)); ?>" class="card mb-4 border-primary"><div class="card-body">
                <strong>Sirkula Care</strong> <span class="badge bg-success">Tiket #<?php echo e($tiketAktif->nomor_tiket); ?></span> <?php echo Fmt::badge($tiketAktif->status); ?>

                <div class="text-small text-muted"><?php echo e($tiketAktif->subjek); ?></div>
            </div></a>
        <?php endif; ?>
        <h6 class="text-muted">Percakapan Transaksi</h6>
        <?php $__empty_1 = true; $__currentLoopData = $percakapan; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $c): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
            <a href="<?php echo e(route('chat.show', $c->conversation_id)); ?>" class="card mb-2"><div class="card-body">
                <div class="d-flex justify-content-between"><strong><?php echo e((int) $uid === (int) $c->buyer_id ? $c->nama_penjual : $c->nama_pembeli); ?></strong><span class="text-small text-muted"><?php echo e(Fmt::tglJam($c->last_message_at)); ?></span></div>
                <div class="text-small"><span class="badge bg-light text-dark"><?php echo e($c->judul_listing); ?></span> <?php if($c->tipe_layanan): ?><?php echo Fmt::badge('AKTIF', Fmt::tipe($c->tipe_layanan)); ?><?php endif; ?></div>
                <div class="text-muted text-truncate"><?php echo e($c->pesan_terakhir_teks ?? 'Belum ada pesan'); ?></div>
            </div></a>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
            <div class="card"><div class="card-body text-center text-muted py-5">Belum ada percakapan. Buka sebuah barang lalu tekan "Chat Penjual".</div></div>
        <?php endif; ?>
    </div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/chat/index.blade.php ENDPATH**/ ?>
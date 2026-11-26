
<?php
    use App\Support\Fmt;
    $warnaTipe = ['PRELOVED' => 'primary', 'TUKAR_TAMBAH' => 'warning', 'SEWA' => 'info'][$l->tipe_layanan] ?? 'secondary';
?>
<div class="card h-100 sirkula-card">
    <a href="<?php echo e(route('katalog.show', $l->listing_id)); ?>" class="position-relative d-block">
        <img src="<?php echo e(Fmt::gambar($l->gambar_utama)); ?>" class="card-img-top sirkula-thumb" alt="<?php echo e($l->judul); ?>" />
        <span class="badge bg-<?php echo e($warnaTipe); ?> position-absolute top-0 start-0 m-2"><?php echo e(Fmt::tipe($l->tipe_layanan)); ?></span>
        <?php if($l->status !== 'AKTIF'): ?>
            <span class="badge bg-dark position-absolute top-0 end-0 m-2"><?php echo e(Fmt::label($l->status)); ?></span>
        <?php endif; ?>
    </a>
    <div class="card-body pb-2">
        <a href="<?php echo e(route('katalog.show', $l->listing_id)); ?>" class="heading d-block mb-1 text-truncate-2"><?php echo e($l->judul); ?></a>
        <div class="text-muted text-small mb-2"><?php echo e($l->nama_kategori); ?> &middot; <?php echo e(Fmt::label($l->kondisi)); ?></div>
        <div class="d-flex justify-content-between align-items-center">
            <div class="fw-bold text-primary">
                <?php echo e(Fmt::rp($l->harga_tampil)); ?><?php if($l->tipe_layanan === 'SEWA'): ?><span class="text-muted text-small fw-normal"> /hari</span><?php endif; ?>
            </div>
            <div class="text-small text-warning">&#9733; <?php echo e(number_format($l->rating_penjual, 1)); ?></div>
        </div>
    </div>
    <div class="card-footer bg-transparent border-0 pt-0 text-small text-muted">
        <?php echo e($l->nama_penjual); ?> &middot; <?php echo e($l->nama_safezone ?? $l->kota_penjual); ?>

    </div>
</div>
<?php /**PATH C:\laragon\www\sirkula\resources\views/layouts/partials/listing-card.blade.php ENDPATH**/ ?>
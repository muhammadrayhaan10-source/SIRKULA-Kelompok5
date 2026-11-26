<?php $__env->startSection('title', $listing->exists ? 'Edit Listing' : 'Pasang Listing Baru'); ?>
<?php $__env->startSection('content'); ?>
    <?php
        use App\Support\Fmt;
        $tipe = old('tipe_layanan', $listing->tipe_layanan);
        $edit = $listing->exists;
    ?>
    <div class="container">
        <?php echo $__env->make('layouts.partials.page-title', ['title' => $edit ? 'Edit Listing' : 'Pasang Listing Baru', 'sub' => 'Isi data barang sesuai kondisi sebenarnya agar pembeli percaya.'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        <form action="<?php echo e($edit ? route('listing.update', $listing->listing_id) : route('listing.store')); ?>" method="POST" enctype="multipart/form-data" class="card"><div class="card-body">
            <?php echo csrf_field(); ?> <?php if($edit): ?> <?php echo method_field('PUT'); ?> <?php endif; ?>
            <div class="row g-3">
                <div class="col-12">
                    <label class="form-label">Mode transaksi</label>
                    <div class="btn-group w-100" role="group">
                        <?php $__currentLoopData = ['PRELOVED', 'SEWA', 'TUKAR_TAMBAH']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $t): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <input type="radio" class="btn-check" name="tipe_layanan" id="t<?php echo e($t); ?>" value="<?php echo e($t); ?>" <?php if($tipe === $t): echo 'checked'; endif; ?> <?php if($edit): echo 'disabled'; endif; ?> onchange="ubahTipe(this.value)">
                            <label class="btn btn-outline-primary" for="t<?php echo e($t); ?>"><?php echo e(Fmt::tipe($t)); ?></label>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </div>
                </div>
                <div class="col-12 col-md-8"><label class="form-label">Judul & seri barang</label><input name="judul" value="<?php echo e(old('judul', $listing->judul)); ?>" class="form-control" required></div>
                <div class="col-12 col-md-4"><label class="form-label">Merek</label><input name="merek" value="<?php echo e(old('merek', $listing->merek)); ?>" class="form-control"></div>
                <div class="col-12 col-md-4"><label class="form-label">Kategori sirkular</label>
                    <select name="category_id" class="form-select" required><?php $__currentLoopData = $kategori; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k->category_id); ?>" <?php if(old('category_id', $listing->category_id) == $k->category_id): echo 'selected'; endif; ?>><?php echo e($k->nama_kategori); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-6 col-md-4"><label class="form-label">Kondisi</label>
                    <select name="kondisi" class="form-select"><?php $__currentLoopData = ['SEPERTI_BARU', 'BAIK', 'CUKUP', 'PERLU_PERBAIKAN']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($k); ?>" <?php if(old('kondisi', $listing->kondisi) === $k): echo 'selected'; endif; ?>><?php echo e(Fmt::label($k)); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-6 col-md-4"><label class="form-label">Stok / unit</label><input type="number" name="stok" min="1" value="<?php echo e(old('stok', $listing->stok ?? 1)); ?>" class="form-control" required></div>

                <div class="col-12 col-md-4 f-harga"><label class="form-label">Harga produk (Rp)</label><input type="number" name="harga" min="1000" value="<?php echo e(old('harga', $listing->harga ?: '')); ?>" class="form-control"></div>
                <div class="col-12 col-md-4 f-sewa"><label class="form-label">Tarif sewa / hari (Rp)</label><input type="number" name="harga_sewa_per_hari" min="1000" value="<?php echo e(old('harga_sewa_per_hari', $listing->harga_sewa_per_hari)); ?>" class="form-control"></div>
                <div class="col-6 col-md-4 f-sewa"><label class="form-label">Deposit (Rp)</label><input type="number" name="deposit_sewa" min="0" value="<?php echo e(old('deposit_sewa', $listing->deposit_sewa)); ?>" class="form-control"></div>
                <div class="col-6 col-md-2 f-sewa"><label class="form-label">Min. hari</label><input type="number" name="min_durasi_hari" min="1" value="<?php echo e(old('min_durasi_hari', $listing->min_durasi_hari)); ?>" class="form-control"></div>
                <div class="col-6 col-md-2 f-sewa"><label class="form-label">Maks. hari</label><input type="number" name="max_durasi_hari" min="1" value="<?php echo e(old('max_durasi_hari', $listing->max_durasi_hari)); ?>" class="form-control"></div>
                <div class="col-12 f-preloved"><div class="form-check"><input type="checkbox" class="form-check-input" name="terima_tukar_tambah" value="1" id="ttt" <?php if(old('terima_tukar_tambah', $listing->terima_tukar_tambah)): echo 'checked'; endif; ?>><label for="ttt" class="form-check-label">Terima tukar tambah untuk barang ini</label></div></div>

                <div class="col-12 col-md-6"><label class="form-label">SafeZone serah terima</label>
                    <select name="safezone_id" class="form-select"><option value="">— pilih saat pesanan diterima —</option><?php $__currentLoopData = $safezones; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $z): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><option value="<?php echo e($z->safezone_id); ?>" <?php if(old('safezone_id', $listing->safezone_id) == $z->safezone_id): echo 'selected'; endif; ?>><?php echo e($z->nama_lokasi); ?></option><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></select></div>
                <div class="col-12 col-md-6"><label class="form-label">Setelah disimpan</label>
                    <select name="aksi_simpan" class="form-select"><option value="AJUKAN" <?php if(old('aksi_simpan') === 'AJUKAN'): echo 'selected'; endif; ?>>Ajukan ke admin untuk ditinjau</option><option value="DRAFT" <?php if(old('aksi_simpan', 'DRAFT') === 'DRAFT'): echo 'selected'; endif; ?>>Simpan sebagai draft</option></select>
                    <div class="text-small text-muted mt-1">Listing tayang di katalog setelah disetujui admin. Status saat ini: <?php echo e($edit ? $listing->status : 'baru'); ?></div></div>
                <div class="col-12"><label class="form-label">Kelengkapan & catatan khusus</label><textarea name="deskripsi" rows="3" class="form-control"><?php echo e(old('deskripsi', $listing->deskripsi)); ?></textarea></div>
                <div class="col-12"><label class="form-label">Spesifikasi (satu baris satu item, format <code>Nama: nilai</code>)</label><textarea name="spesifikasi_teks" rows="3" class="form-control" placeholder="Battery Health: 89%&#10;Kelengkapan: Fullset"><?php echo e(old('spesifikasi_teks', $spesifikasiTeks)); ?></textarea></div>
                <div class="col-12"><label class="form-label">Foto barang asli (maks. 5, jpg/png/webp)</label><input type="file" name="foto[]" multiple accept="image/*" class="form-control">
                    <?php if($gambar->count()): ?><div class="d-flex gap-2 mt-2"><?php $__currentLoopData = $gambar; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $g): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?><img src="<?php echo e(Fmt::gambar($g->url_gambar)); ?>" style="width: 64px; height: 64px; object-fit: cover;" class="rounded" alt=""><?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?></div><?php endif; ?></div>
            </div>
            <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Simpan Listing</button><a href="<?php echo e(route('listing.index', ['tab' => $tipe])); ?>" class="btn btn-outline-secondary">Batal</a></div>
        </div></form>
    </div>
<?php $__env->stopSection(); ?>
<?php $__env->startPush('scripts'); ?>
<script>
    function ubahTipe(t) {
        document.querySelectorAll('.f-sewa').forEach(e => e.style.display = t === 'SEWA' ? '' : 'none');
        document.querySelectorAll('.f-harga').forEach(e => e.style.display = t === 'SEWA' ? 'none' : '');
        document.querySelectorAll('.f-preloved').forEach(e => e.style.display = t === 'PRELOVED' ? '' : 'none');
    }
    ubahTipe(<?php echo json_encode($tipe, 15, 512) ?>);
</script>
<?php $__env->stopPush(); ?>

<?php echo $__env->make('layouts.app', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\laragon\www\sirkula\resources\views/listing/form.blade.php ENDPATH**/ ?>
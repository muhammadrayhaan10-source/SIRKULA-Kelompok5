
<?php $role = auth()->check() ? auth()->user()->kodeRole() : 'GUEST'; ?>

<?php if($role === 'ADMIN'): ?>
    <li><a href="<?php echo e(route('dashboard')); ?>"><span class="label">Dashboard</span></a></li>
    <li><a href="<?php echo e(route('admin.kategori.index')); ?>"><span class="label">Master: Kategori</span></a></li>
    <li><a href="<?php echo e(route('admin.safezone.index')); ?>"><span class="label">Master: SafeZone</span></a></li>
    <li><a href="<?php echo e(route('admin.listing.index')); ?>"><span class="label">Master: Barang</span></a></li>
    <li><a href="<?php echo e(route('admin.pengajuan.index')); ?>"><span class="label">Pengajuan Listing</span></a></li>
    <li><a href="<?php echo e(route('admin.pesanan.index')); ?>"><span class="label">Semua Transaksi</span></a></li>
    <li><a href="<?php echo e(route('admin.penarikan.index')); ?>"><span class="label">Penarikan Dana</span></a></li>
    <li><a href="<?php echo e(route('admin.voucher.index')); ?>"><span class="label">Voucher</span></a></li>
    <li><a href="<?php echo e(route('admin.user.index')); ?>"><span class="label">Pengguna</span></a></li>
    <li><a href="<?php echo e(route('tiket.index')); ?>"><span class="label">Tiket Bantuan</span></a></li>
    <li><a href="<?php echo e(route('admin.laporan.index')); ?>"><span class="label">Laporan</span></a></li>
    <li><a href="<?php echo e(route('katalog.index')); ?>"><span class="label">Lihat Katalog</span></a></li>
<?php elseif($role === 'USER'): ?>
    <li><a href="<?php echo e(route('dashboard')); ?>"><span class="label">Dashboard</span></a></li>
    <li><a href="<?php echo e(route('katalog.index')); ?>"><span class="label">Katalog</span></a></li>
    <li><a href="<?php echo e(route('katalog.index', ['tipe' => 'PRELOVED'])); ?>"><span class="label">Preloved</span></a></li>
    <li><a href="<?php echo e(route('katalog.index', ['tipe' => 'TUKAR_TAMBAH'])); ?>"><span class="label">Tukar Tambah</span></a></li>
    <li><a href="<?php echo e(route('katalog.index', ['tipe' => 'SEWA'])); ?>"><span class="label">Sewa Barang</span></a></li>
    <li><a href="<?php echo e(route('listing.index')); ?>"><span class="label">Listing Saya</span></a></li>
    <li><a href="<?php echo e(route('pesanan.index')); ?>"><span class="label">Riwayat Transaksi</span></a></li>
    <li><a href="<?php echo e(route('chat.index')); ?>"><span class="label">Chat &amp; Diskusi</span></a></li>
    <li><a href="<?php echo e(route('dompet.index')); ?>"><span class="label">Dompet</span></a></li>
    <li><a href="<?php echo e(route('tiket.index')); ?>"><span class="label">Bantuan</span></a></li>
<?php else: ?>
    <li><a href="<?php echo e(route('katalog.index')); ?>"><span class="label">Katalog</span></a></li>
    <li><a href="<?php echo e(route('katalog.index', ['tipe' => 'PRELOVED'])); ?>"><span class="label">Preloved</span></a></li>
    <li><a href="<?php echo e(route('katalog.index', ['tipe' => 'TUKAR_TAMBAH'])); ?>"><span class="label">Tukar Tambah</span></a></li>
    <li><a href="<?php echo e(route('katalog.index', ['tipe' => 'SEWA'])); ?>"><span class="label">Sewa Barang</span></a></li>
    <li><a href="<?php echo e(route('login')); ?>"><span class="label">Masuk</span></a></li>
    <li><a href="<?php echo e(route('register')); ?>"><span class="label">Daftar</span></a></li>
<?php endif; ?>
<?php /**PATH C:\laragon\www\sirkula\resources\views/layouts/partials/menu-role.blade.php ENDPATH**/ ?>
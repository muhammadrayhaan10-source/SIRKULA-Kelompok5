{{-- Menu navigasi sesuai peran dari tabel roles: Guest, ADMIN (Role 1), USER (Role 2). Dipanggil dari layouts/navbar.blade.php --}}
@php $role = auth()->check() ? auth()->user()->kodeRole() : 'GUEST'; @endphp

@if ($role === 'ADMIN')
    <li>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="label">Dashboard</span>
        </a>
    </li>

    <li>
        <a href="#adminMaster" data-href="{{ route('admin.kategori.index') }}" class="{{ request()->routeIs('admin.kategori.*', 'admin.safezone.*', 'admin.listing.*', 'admin.voucher.*', 'admin.user.*') ? 'active' : '' }}">
            <span class="label">Data Master</span>
        </a>
        <ul id="adminMaster">
            <li><a href="{{ route('admin.kategori.index') }}" class="{{ request()->routeIs('admin.kategori.*') ? 'active' : '' }}"><span class="label">Kategori</span></a></li>
            <li><a href="{{ route('admin.safezone.index') }}" class="{{ request()->routeIs('admin.safezone.*') ? 'active' : '' }}"><span class="label">SafeZone</span></a></li>
            <li><a href="{{ route('admin.listing.index') }}" class="{{ request()->routeIs('admin.listing.*') ? 'active' : '' }}"><span class="label">Data Barang</span></a></li>
            <li><a href="{{ route('admin.voucher.index') }}" class="{{ request()->routeIs('admin.voucher.*') ? 'active' : '' }}"><span class="label">Voucher</span></a></li>
            <li><a href="{{ route('admin.user.index') }}" class="{{ request()->routeIs('admin.user.*') ? 'active' : '' }}"><span class="label">Pengguna</span></a></li>
        </ul>
    </li>

    <li>
        <a href="#adminOperasional" data-href="{{ route('admin.pengajuan.index') }}" class="{{ request()->routeIs('admin.pengajuan.*', 'admin.pesanan.*', 'admin.penarikan.*', 'tiket.*') ? 'active' : '' }}">
            <span class="label">Operasional</span>
        </a>
        <ul id="adminOperasional">
            <li><a href="{{ route('admin.pengajuan.index') }}" class="{{ request()->routeIs('admin.pengajuan.*') ? 'active' : '' }}"><span class="label">Pengajuan Listing</span></a></li>
            <li><a href="{{ route('admin.pesanan.index') }}" class="{{ request()->routeIs('admin.pesanan.*') ? 'active' : '' }}"><span class="label">Semua Transaksi</span></a></li>
            <li><a href="{{ route('admin.penarikan.index') }}" class="{{ request()->routeIs('admin.penarikan.*') ? 'active' : '' }}"><span class="label">Penarikan Dana</span></a></li>
            <li><a href="{{ route('tiket.index') }}" class="{{ request()->routeIs('tiket.*') ? 'active' : '' }}"><span class="label">Tiket Bantuan</span></a></li>
        </ul>
    </li>

    <li>
        <a href="{{ route('admin.laporan.index') }}" class="{{ request()->routeIs('admin.laporan.*') ? 'active' : '' }}">
            <span class="label">Laporan</span>
        </a>
    </li>

    <li>
        <a href="{{ route('katalog.index') }}" class="{{ request()->routeIs('katalog.*') ? 'active' : '' }}">
            <span class="label">Lihat Katalog</span>
        </a>
    </li>

@elseif ($role === 'USER')
    <li>
        <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <span class="label">Dashboard</span>
        </a>
    </li>

    <li>
        <a href="#userKatalog" data-href="{{ route('katalog.index') }}" class="{{ request()->routeIs('katalog.*') ? 'active' : '' }}">
            <span class="label">Katalog</span>
        </a>
        <ul id="userKatalog">
            <li><a href="{{ route('katalog.index') }}" class="{{ request()->routeIs('katalog.index') && !request()->has('tipe') ? 'active' : '' }}"><span class="label">Semua Barang</span></a></li>
            <li><a href="{{ route('katalog.index', ['tipe' => 'PRELOVED']) }}" class="{{ request('tipe') === 'PRELOVED' ? 'active' : '' }}"><span class="label">Preloved</span></a></li>
            <li><a href="{{ route('katalog.index', ['tipe' => 'TUKAR_TAMBAH']) }}" class="{{ request('tipe') === 'TUKAR_TAMBAH' ? 'active' : '' }}"><span class="label">Tukar Tambah</span></a></li>
            <li><a href="{{ route('katalog.index', ['tipe' => 'SEWA']) }}" class="{{ request('tipe') === 'SEWA' ? 'active' : '' }}"><span class="label">Sewa Barang</span></a></li>
        </ul>
    </li>

    <li>
        <a href="{{ route('listing.index') }}" class="{{ request()->routeIs('listing.*') ? 'active' : '' }}">
            <span class="label">Listing Saya</span>
        </a>
    </li>

    <li>
        <a href="{{ route('pesanan.index') }}" class="{{ request()->routeIs('pesanan.*') ? 'active' : '' }}">
            <span class="label">Transaksi</span>
        </a>
    </li>

    <li>
        <a href="{{ route('chat.index') }}" class="{{ request()->routeIs('chat.*') ? 'active' : '' }}">
            <span class="label">Chat &amp; Diskusi</span>
        </a>
    </li>

@else
    <li>
        <a href="#guestKatalog" data-href="{{ route('katalog.index') }}" class="{{ request()->routeIs('katalog.*') ? 'active' : '' }}">
            <span class="label">Katalog</span>
        </a>
        <ul id="guestKatalog">
            <li><a href="{{ route('katalog.index') }}" class="{{ request()->routeIs('katalog.index') && !request()->has('tipe') ? 'active' : '' }}"><span class="label">Semua Barang</span></a></li>
            <li><a href="{{ route('katalog.index', ['tipe' => 'PRELOVED']) }}" class="{{ request('tipe') === 'PRELOVED' ? 'active' : '' }}"><span class="label">Preloved</span></a></li>
            <li><a href="{{ route('katalog.index', ['tipe' => 'TUKAR_TAMBAH']) }}" class="{{ request('tipe') === 'TUKAR_TAMBAH' ? 'active' : '' }}"><span class="label">Tukar Tambah</span></a></li>
            <li><a href="{{ route('katalog.index', ['tipe' => 'SEWA']) }}" class="{{ request('tipe') === 'SEWA' ? 'active' : '' }}"><span class="label">Sewa Barang</span></a></li>
        </ul>
    </li>

    <li class="d-xl-none">
        <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'active' : '' }}">
            <span class="label">Masuk</span>
        </a>
    </li>

    <li class="d-xl-none">
        <a href="{{ route('register') }}" class="{{ request()->routeIs('register') ? 'active' : '' }}">
            <span class="label">Daftar</span>
        </a>
    </li>
@endif

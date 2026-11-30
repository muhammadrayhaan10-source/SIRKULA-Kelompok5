<div id="nav" class="nav-container d-flex">
    <div class="nav-content d-flex">
        <!-- Logo Start -->
        <div class="logo position-relative">
            <a href="{{ auth()->check() ? route(auth()->user()->homeRoute()) : route('katalog.index') }}" class="d-flex align-items-center h-100">
                <img src="{{ asset('img/sirkula/logo.svg') }}" alt="SIRKULA" style="height: 34px; width: auto;" />
                <span class="fw-bold text-primary ms-2 d-none d-md-inline" style="letter-spacing: .5px;">SIRKULA</span>
            </a>
        </div>
        <!-- Logo End -->

        @auth
        <!-- User Menu Start -->
        <div class="user-container d-flex">
            <a href="#" class="d-flex user position-relative" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <img class="profile" alt="profile" src="{{ auth()->user()->foto_profil ? asset(auth()->user()->foto_profil) : asset('img/profile/profile-9.webp') }}" />
                <div class="name">{{ auth()->user()->nama }}</div>
            </a>
            <div class="dropdown-menu dropdown-menu-end user-menu wide">
                <div class="row mb-3 ms-0 me-0">
                    <div class="col-12 ps-1 mb-2">
                        <div class="text-extra-small text-primary">AKUN &middot; {{ auth()->user()->role->nama }}</div>
                    </div>
                    <div class="col-6 ps-1 pe-1">
                        <ul class="list-unstyled">
                            <li><a href="{{ route('profil.saya') }}">Profil Saya</a></li>
                            @if (auth()->user()->isUser())
                                <li><a href="{{ route('dompet.index') }}">Dompet SirkulaPay</a></li>
                            @endif
                        </ul>
                    </div>
                    <div class="col-6 pe-1 ps-1">
                        <ul class="list-unstyled">
                            <li><a href="{{ route('tiket.index') }}">Pusat Bantuan</a></li>
                            <li><a href="{{ route('notifikasi.index') }}">Notifikasi</a></li>
                        </ul>
                    </div>
                </div>
                <div class="row mb-1 ms-0 me-0">
                    <div class="col-12 p-1 mb-3 pt-3"><div class="separator-light"></div></div>
                    <div class="col-12 ps-1 pe-1">
                        <form action="{{ route('logout') }}" method="POST" class="d-inline-flex align-items-center">
                            @csrf
                            <i data-acorn-icon="logout" class="me-2" data-acorn-size="17"></i>
                            <button type="submit" class="align-middle border-0 bg-transparent p-0 shadow-none focus:outline-none text-reset">Keluar</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- User Menu End -->

        @else
        <!-- Guest Start -->
        <div class="user-container d-flex align-items-center gap-2">
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-primary">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-sm btn-primary">Daftar</a>
        </div>
        <!-- Guest End -->
        @endauth

        <!-- Icons Menu Start -->
        <ul class="list-unstyled list-inline text-center menu-icons" style="position: relative; z-index: 1050;">
            @if (auth()->check() && auth()->user()->isUser())
                <li class="list-inline-item">
                    <a href="{{ route('keranjang.index') }}" title="Keranjang">
                        <div class="position-relative d-inline-flex">
                            <i data-acorn-icon="cart" data-acorn-size="18"></i>
                            @if ($jumlahKeranjang > 0)
                                <span class="badge bg-primary position-absolute top-0 start-100 translate-middle rounded-pill" style="font-size: .6rem;">{{ $jumlahKeranjang }}</span>
                            @endif
                        </div>
                    </a>
                </li>
            @endif
            <li class="list-inline-item">
                <a href="#" id="pinButton" class="pin-button">
                    <i data-acorn-icon="lock-on" class="unpin" data-acorn-size="18"></i>
                    <i data-acorn-icon="lock-off" class="pin" data-acorn-size="18"></i>
                </a>
            </li>
            <li class="list-inline-item">
                <a href="#" id="colorButton">
                    <i data-acorn-icon="light-on" class="light" data-acorn-size="18"></i>
                    <i data-acorn-icon="light-off" class="dark" data-acorn-size="18"></i>
                </a>
            </li>
            @auth
            <li class="list-inline-item">
                <a href="{{ route('notifikasi.index') }}" class="d-inline-flex align-items-center" title="Notifikasi">
                    <div class="position-relative d-inline-flex">
                        <i data-acorn-icon="bell" data-acorn-size="18"></i>
                        @if ($notifBaru > 0)
                            <span class="position-absolute notification-dot rounded-xl"></span>
                        @endif
                    </div>
                </a>
            </li>
            @endauth
        </ul>
        <!-- Icons Menu End -->

        <!-- Menu Start -->
        <div class="menu-container flex-grow-1">
            <ul id="menu" class="menu">
                @include('layouts.partials.menu-role')
            </ul>
        </div>
        <!-- Menu End -->

        <!-- Mobile Buttons Start -->
        <div class="mobile-buttons-container">
            <a href="#" id="mobileMenuButton" class="menu-button"><i data-acorn-icon="menu"></i></a>
        </div>
        <!-- Mobile Buttons End -->
    </div>
    <div class="nav-shadow"></div>
</div>

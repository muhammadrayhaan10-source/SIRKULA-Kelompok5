<style>
    @media (min-width: 1200px) {
        #nav,
        #nav .nav-content,
        #nav .menu-container,
        #nav .menu-container #menu {
            overflow: visible !important;
        }
        #nav .menu-container #menu > li {
            position: relative;
        }
        #nav .menu-container #menu > li > a {
            padding-left: 0.65rem !important;
            padding-right: 0.65rem !important;
            font-size: 0.875rem !important;
            white-space: nowrap;
        }
        #nav .menu-container #menu > li.sirkula-open > ul {
            display: block !important;
            opacity: 1 !important;
            visibility: visible !important;
            pointer-events: auto !important;
            position: absolute;
            top: 100%;
            left: 0;
            min-width: 190px;
            background: var(--foreground, #ffffff);
            border-radius: 0.75rem;
            padding: 0.5rem 0;
            margin-top: 0.25rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.12);
            z-index: 1060;
            list-style: none;
        }
        #nav .menu-container #menu > li.sirkula-open > ul li a {
            display: block;
            padding: 0.45rem 1rem;
            color: var(--body, #333333) !important;
            font-size: 0.875rem;
            white-space: nowrap;
        }
        #nav .menu-container #menu > li.sirkula-open > ul li a:hover,
        #nav .menu-container #menu > li.sirkula-open > ul li a.active {
            background-color: rgba(25, 135, 84, 0.08);
            color: var(--primary, #198754) !important;
            font-weight: 600;
        }
        #nav .menu-icons .list-inline-item:not(:last-child) {
            margin-right: 0.65rem !important;
        }
    }
</style>

<div id="nav" class="nav-container d-flex">
    <div class="nav-content d-flex">
        <!-- Logo Start -->
        <div class="logo position-relative">
            <a href="{{ auth()->check() ? route(auth()->user()->homeRoute()) : route('katalog.index') }}" class="d-flex align-items-center h-100">
                <img src="{{ asset('img/sirkula/logo.svg') }}" alt="SIRKULA" style="height: 36px; width: auto;" />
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
            <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">Masuk</a>
            <a href="{{ route('register') }}" class="btn btn-sm btn-light text-primary fw-semibold">Daftar</a>
        </div>
        <!-- Guest End -->
        @endauth

        <!-- Icons Menu Start -->
        <ul class="list-unstyled list-inline text-center menu-icons" style="position: relative; z-index: 1050;">
            @if (auth()->check() && auth()->user()->isUser())
    <li class="list-inline-item">
        <a href="{{ route('keranjang.index') }}" title="Keranjang" class="d-inline-flex align-items-center">
            <div class="position-relative d-inline-flex align-items-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="8" cy="17" r="1.25"></circle>
                    <circle cx="15" cy="17" r="1.25"></circle>
                    <path d="M2 3h2.2l1.6 9.2a1.5 1.5 0 0 0 1.48 1.25h7.64a1.5 1.5 0 0 0 1.46-1.16L17.8 6.5H5"></path>
                </svg>
                @if ($jumlahKeranjang > 0)
                    <span class="badge bg-primary position-absolute top-0 start-100 translate-middle rounded-pill" style="font-size: .6rem;">{{ $jumlahKeranjang }}</span>
                @endif
            </div>
        </a>
    </li>
@endif
            <li class="list-inline-item">
                <a href="#" id="colorButton" title="Ubah Tema">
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

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const dropdownTriggers = document.querySelectorAll('#nav .menu-container #menu > li > a[href^="#"]');

        dropdownTriggers.forEach(function (trigger) {
            trigger.addEventListener('click', function (e) {
                if (window.innerWidth < 1200) return;
                e.preventDefault();
                e.stopPropagation();

                const parentLi = this.parentElement;
                const isOpen = parentLi.classList.contains('sirkula-open');

                document.querySelectorAll('#nav .menu-container #menu > li.sirkula-open').forEach(function (item) {
                    item.classList.remove('sirkula-open');
                });

                if (!isOpen) {
                    parentLi.classList.add('sirkula-open');
                }
            });
        });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('#nav .menu-container #menu')) {
                document.querySelectorAll('#nav .menu-container #menu > li.sirkula-open').forEach(function (item) {
                    item.classList.remove('sirkula-open');
                });
            }
        });
    });
</script>

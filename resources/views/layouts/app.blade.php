<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fff9f0">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Caveat:wght@700&family=DM+Serif+Display&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}?v=17" rel="stylesheet">
    @stack('head')
</head>
<body class="d-flex flex-column min-vh-100">
@php($user = auth()->user())
<a href="#main" class="visually-hidden-focusable btn btn-primary position-absolute m-2" style="z-index: 2000">Lewati ke konten</a>

<nav class="navbar navbar-expand-lg site-nav sticky-top py-2" aria-label="Navigasi utama">
    <div class="container">
        <a class="navbar-brand brand d-flex align-items-center gap-2 me-lg-4" href="{{ $user ? $user->homeRoute() : route('home') }}">
            <span class="brand-mark"><x-icon name="logo" /></span>{{ config('app.name') }}
        </a>

        <div class="d-flex align-items-center gap-1 order-lg-last">
            @if (! $user || $user->isPembeli())
                <a href="{{ route('home') }}#cari" class="btn btn-icon d-none d-sm-inline-grid" aria-label="Cari menu"><i class="bi bi-search" aria-hidden="true"></i></a>
            @endif
            @auth
                @if ($user->isPembeli())
                    <a href="{{ route('cart.index') }}" class="btn btn-icon" aria-label="Keranjang, {{ $cartCount }} item">
                        <i class="bi bi-bag" aria-hidden="true"></i>
                        @if ($cartCount)<span class="count-badge">{{ $cartCount }}</span>@endif
                    </a>
                @endif
                <div class="dropdown">
                    <button class="btn btn-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi" id="bellButton">
                        <i class="bi bi-bell" aria-hidden="true"></i>
                        <span class="count-badge badge-alert {{ $unreadCount ? '' : 'd-none' }}" id="bellCount" aria-live="polite">{{ $unreadCount }}</span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end p-0 notif-menu">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong>Notifikasi</strong>
                            <a href="{{ route('notifications.index') }}" class="small">Lihat semua</a>
                        </div>
                        <div id="bellList" class="notif-list"><div class="text-muted small p-3">Memuat…</div></div>
                        <div class="border-top px-3 py-2 d-none" id="pushPrompt">
                            <button type="button" class="btn btn-sm btn-outline-primary w-100" id="enablePush">
                                <i class="bi bi-phone-vibrate" aria-hidden="true"></i> Aktifkan notifikasi browser
                            </button>
                        </div>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="btn btn-icon" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Akun {{ $user->name }}">
                        <span class="avatar">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><div class="dropdown-item-text"><div class="fw-semibold">{{ $user->name }}</div><div class="small text-muted">{{ $user->role->label() }} · {{ $user->email }}</div></div></li>
                        <li><hr class="dropdown-divider"></li>
                        @if ($user->isAdmin())
                            <li class="d-lg-none"><a class="dropdown-item" href="{{ route('admin.categories.index') }}"><i class="bi bi-tags me-1" aria-hidden="true"></i> Kategori menu</a></li>
                        @endif
                        @unless ($user->isPembeli())
                            <li class="d-lg-none"><a class="dropdown-item" href="{{ route('notifications.index') }}"><i class="bi bi-bell me-1" aria-hidden="true"></i> Semua notifikasi</a></li>
                            <li class="d-lg-none"><hr class="dropdown-divider"></li>
                        @endunless
                        <li>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Keluar</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @endauth
            @guest
            <button class="navbar-toggler border-0 btn-icon" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu">
                <i class="bi bi-list fs-4" aria-hidden="true"></i>
            </button>
            @endguest
        </div>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav mx-lg-auto py-2 py-lg-0">
                <?php
                    $links = match (true) {
                        ! $user => [['home', 'Beranda', 'home'], ['home', 'Restoran', 'restaurants.*', '#restoran'], ['register.seller', 'Buka Restoran', 'register.seller']],
                        $user->isPembeli() => [['home', 'Beranda', 'home'], ['dashboard', 'Dashboard', 'dashboard'], ['orders.index', 'Pesanan Saya', 'orders.*|transactions.*'], ['cart.index', 'Keranjang', 'cart.*|checkout.*']],
                        $user->isPenjual() => [['seller.dashboard', 'Dashboard', 'seller.dashboard'], ['seller.orders.index', 'Pesanan Masuk', 'seller.orders.*'], ['seller.menus.index', 'Menu', 'seller.menus.*'], ['seller.reports.index', 'Laporan', 'seller.reports.*'], ['seller.restaurant.edit', 'Restoran', 'seller.restaurant.*']],
                        default => [['admin.dashboard', 'Dashboard', 'admin.dashboard'], ['admin.restaurants.index', 'Restoran', 'admin.restaurants.*'], ['admin.users.index', 'Pengguna', 'admin.users.*'], ['admin.categories.index', 'Kategori', 'admin.categories.*'], ['admin.transactions.index', 'Transaksi', 'admin.transactions.*'], ['admin.reports.index', 'Laporan', 'admin.reports.*']],
                    };
                ?>
                @foreach ($links as $link)
                    @php($active = request()->routeIs(...explode('|', $link[2])))
                    <li class="nav-item">
                        <a class="nav-link {{ $active ? 'active' : '' }}" href="{{ route($link[0]).($link[3] ?? '') }}" @if($active) aria-current="page" @endif>{{ $link[1] }}</a>
                    </li>
                @endforeach
            </ul>
            @guest
                <div class="d-flex gap-2 pb-3 pb-lg-0">
                    <a href="{{ route('login') }}" class="btn btn-light">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-primary">Daftar</a>
                </div>
            @endguest
        </div>
    </div>
</nav>

<main id="main" class="flex-grow-1 py-4">
    <div class="container">
        @include('partials.flash')
        @yield('content')
    </div>
</main>

<footer class="site-footer">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <a class="brand d-inline-flex align-items-center gap-2 mb-2" href="{{ route('home') }}">
                    <span class="brand-mark"><x-icon name="logo" /></span>{{ config('app.name') }}
                </a>
                <p class="small mb-3">Makanan enak, sekali bayar. Pesan dari banyak restoran untuk dine-in atau takeaway.</p>
                <p class="small mb-0"><i class="bi bi-shield-check me-1" aria-hidden="true"></i> Pembayaran simulasi dengan Midtrans Sandbox</p>
            </div>
            <div class="col-6 col-lg-2">
                <h3>Jelajahi</h3>
                <ul>
                    <li><a href="{{ route('home') }}">Beranda</a></li>
                    <li><a href="{{ route('home') }}#restoran">Restoran</a></li>
                    <li><a href="{{ route('home') }}#kategori">Kategori</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-3">
                <h3>Kategori</h3>
                <ul class="cat-links">
                    @foreach (\App\Models\Category::orderBy('name')->limit(6)->get() as $c)
                        <li><a href="{{ route('home', ['category' => $c->id]) }}#restoran">{{ $c->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="col-lg-3">
                <h3>Punya restoran?</h3>
                <p class="small">Daftarkan restoranmu, kelola menu, dan terima pesanan tanpa antre kasir.</p>
                <a href="{{ route('register.seller') }}" class="btn btn-primary btn-sm">Daftar sebagai penjual <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
    <div class="bottom">
        <div class="container py-3 d-flex flex-wrap justify-content-between gap-2">
            <span>&copy; {{ date('Y') }} {{ config('app.name') }} — Final Project Web Framework</span>
            <span>Dibuat dengan Laravel &amp; Bootstrap 5</span>
        </div>
    </div>
</footer>

@include('partials.bottom-nav')

<div class="toast-container position-fixed end-0 p-3" id="toastStack" aria-live="polite"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@auth
    <script>
        window.App = {
            pollUrl: @json(route('notifications.poll')),
            userId: {{ $user->id }},
            appName: @json(config('app.name')),
        };
    </script>
@endauth
<script src="{{ asset('js/app.js') }}?v=4"></script>
@stack('scripts')
</body>
</html>

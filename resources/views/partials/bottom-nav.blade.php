{{-- Navigasi bawah khusus layar HP (< 992px). Maks. 5 tujuan utama per peran. --}}
<?php
    $user = auth()->user();
    $items = match (true) {
        ! $user => [['home', 'house', 'Beranda', 'home'], ['login', 'box-arrow-in-right', 'Masuk', 'login'], ['register', 'person-plus', 'Daftar', 'register'], ['register.seller', 'shop', 'Buka Toko', 'register.seller']],
        $user->isPembeli() => [['home', 'house', 'Beranda', 'home|restaurants.*'], ['dashboard', 'grid', 'Dashboard', 'dashboard'], ['cart.index', 'bag', 'Keranjang', 'cart.*|checkout.*', $cartCount], ['orders.index', 'receipt', 'Pesanan', 'orders.*|transactions.*'], ['notifications.index', 'bell', 'Notifikasi', 'notifications.*']],
        $user->isPenjual() => [['seller.dashboard', 'grid', 'Dashboard', 'seller.dashboard'], ['seller.orders.index', 'receipt', 'Pesanan', 'seller.orders.*'], ['seller.menus.index', 'journal-text', 'Menu', 'seller.menus.*'], ['seller.reports.index', 'bar-chart', 'Laporan', 'seller.reports.*'], ['seller.restaurant.edit', 'shop', 'Toko', 'seller.restaurant.*']],
        default => [['admin.dashboard', 'grid', 'Dashboard', 'admin.dashboard'], ['admin.restaurants.index', 'shop', 'Restoran', 'admin.restaurants.*'], ['admin.transactions.index', 'receipt', 'Transaksi', 'admin.transactions.*'], ['admin.users.index', 'people', 'Pengguna', 'admin.users.*|admin.categories.*'], ['admin.reports.index', 'bar-chart', 'Laporan', 'admin.reports.*']],
    };
?>
<nav class="bottom-nav d-lg-none" aria-label="Navigasi bawah">
    @foreach ($items as $item)
        @php($active = request()->routeIs(...explode('|', $item[3])))
        <a href="{{ route($item[0]) }}" class="{{ $active ? 'active' : '' }}" @if($active) aria-current="page" @endif>
            <span class="position-relative">
                <i class="bi bi-{{ $item[1] }}" aria-hidden="true"></i>
                @if (! empty($item[4]))<span class="count-badge">{{ $item[4] }}</span>@endif
            </span>
            <span class="lbl">{{ $item[2] }}</span>
        </a>
    @endforeach
</nav>

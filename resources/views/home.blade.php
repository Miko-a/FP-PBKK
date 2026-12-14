@extends('layouts.app')
@section('title', 'Pesan makanan dari banyak restoran')

@section('content')
{{-- ===== Hero ===== --}}
<section class="hero mb-5" id="cari" aria-labelledby="heroTitle">
    <div class="row align-items-center g-4">
        <div class="col-md-6">
            <div class="eyebrow">Food ordering</div>
            <h1 class="hero-title" id="heroTitle">Makanan Enak, Sekali Bayar dari Banyak Restoran</h1>
            <p class="hero-lead mb-4">Pilih nasi di satu stan dan minuman di stan lain tanpa antre dua kali. Dine-in atau takeaway, statusnya langsung muncul di HP-mu.</p>
            <form action="{{ route('home') }}#restoran" method="GET" class="search-pill" role="search">
                <i class="bi bi-search" aria-hidden="true"></i>
                <label for="q" class="visually-hidden">Cari menu atau restoran</label>
                <input type="search" id="q" name="q" value="{{ $q }}" placeholder="Cari menu atau restoran…">
                @if ($categoryId)<input type="hidden" name="category" value="{{ $categoryId }}">@endif
                <button class="btn btn-primary btn-round" aria-label="Cari"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>
            <div class="hero-perks">
                <span><x-icon name="bike" /> Siap cepat</span>
                <span><x-icon name="leaf" /> Bahan segar</span>
                <span><x-icon name="shield" /> Bayar aman</span>
            </div>
        </div>
        <div class="col-md-6">
            @include('partials.hero-art')
        </div>
    </div>
</section>

{{-- ===== Kategori ===== --}}
<section class="mb-5" id="kategori" aria-label="Kategori menu">
    <div class="cat-strip">
        @foreach ($categories as $category)
            @php($isActive = $categoryId === $category->id)
            <a href="{{ $isActive ? route('home', array_filter(['q' => $q])) : route('home', array_filter(['q' => $q, 'category' => $category->id])) }}#restoran"
               class="cat-tile {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="true" @endif>
                <span class="cat-circle"><x-icon :name="$category->iconKey()" /></span>
                <span class="cat-name">{{ $category->name }}</span>
                <span class="cat-cta">{{ $isActive ? 'Hapus filter' : 'Lihat menu' }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
            </a>
        @endforeach
    </div>
</section>

{{-- ===== Hasil pencarian menu ===== --}}
@if ($searching)
    <section class="mb-5" aria-labelledby="menuResults">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <h2 class="section-title" id="menuResults">Menu yang cocok <span class="text-muted fs-5">({{ $menus->count() }})</span></h2>
            <a href="{{ route('home') }}" class="section-link">Hapus pencarian <i class="bi bi-x-lg" aria-hidden="true"></i></a>
        </div>
        @if ($menus->isEmpty())
            <p class="text-muted">Tidak ada menu yang cocok. Coba kata lain atau kategori lain.</p>
        @else
            <div class="row g-3 wide-grid">
                @foreach ($menus as $menu)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <a href="{{ route('restaurants.show', $menu->restaurant) }}#menu-{{ $menu->id }}" class="card resto-card">
                            <div class="card-body d-flex gap-3 align-items-center">
                                <x-thumb :src="$menu->photoUrl()" :name="$menu->name" :icon="$menu->category->iconKey()" />
                                <div class="min-w-0">
                                    <div class="name text-truncate">{{ $menu->name }}</div>
                                    <div class="cuisine text-truncate">{{ $menu->restaurant->name }}</div>
                                    <div class="fw-semibold mt-1">{{ rupiah($menu->price) }}
                                        @unless ($menu->is_available)<span class="badge text-bg-secondary ms-1">Habis</span>@endunless
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endif

{{-- ===== Restoran ===== --}}
<section class="mb-5" id="restoran" aria-labelledby="restoTitle">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
        <h2 class="section-title" id="restoTitle">{{ $searching ? 'Restoran yang cocok' : 'Restoran Populer' }}</h2>
        <span class="text-muted small">{{ $restaurants->total() }} restoran</span>
    </div>
    @if ($restaurants->isEmpty())
        <div class="card"><div class="card-body text-center text-muted py-5">
            <x-icon name="store" style="width:48px;height:48px" class="mb-2" />
            <p class="mb-0">Belum ada restoran yang cocok.</p>
        </div></div>
    @else
        <div class="row g-3 g-lg-4 wide-grid">
            @foreach ($restaurants as $restaurant)
                <div class="col-12 col-sm-6 col-md-4 col-xl-3">@include('partials.restaurant-card')</div>
            @endforeach
        </div>
        <div class="mt-4">{{ $restaurants->fragment('restoran')->links() }}</div>
    @endif
</section>

{{-- ===== Promo ===== --}}
@php($healthy = $categories->first(fn ($c) => $c->iconKey() === 'sayur'))
@if ($healthy && ! $searching)
    <section class="promo mb-5" aria-labelledby="promoTitle">
        <div style="max-width: 420px; position: relative; z-index: 1">
            <h2 id="promoTitle">Pilihan Sehat, Tetap Lezat</h2>
            <p class="mb-4">Soto, gado-gado, dan sayur segar dari restoran sekitar untuk makan siang yang lebih ringan.</p>
            <a href="{{ route('home', ['category' => $healthy->id]) }}#restoran" class="btn btn-light border-0 px-4">Lihat menu sehat <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        @include('partials.promo-art')
    </section>
@endif

{{-- ===== Keunggulan ===== --}}
<section class="panel perks-strip" aria-label="Keunggulan {{ config('app.name') }}">
    <div class="perk"><span class="perk-icon"><x-icon name="store" /></span><div><strong>Banyak restoran</strong><span>Satu keranjang untuk menu dari beberapa restoran.</span></div></div>
    <div class="perk"><span class="perk-icon"><x-icon name="shield" /></span><div><strong>Pembayaran aman</strong><span>QRIS, e-wallet, VA, dan kartu via Midtrans.</span></div></div>
    <div class="perk"><span class="perk-icon"><x-icon name="bell" /></span><div><strong>Status real-time</strong><span>Pop-up otomatis saat pesanan siap.</span></div></div>
    <div class="perk"><span class="perk-icon"><x-icon name="tray" /></span><div><strong>Dine-in / takeaway</strong><span>Pilih per restoran, cukup isi nomor meja.</span></div></div>
</section>
@endsection

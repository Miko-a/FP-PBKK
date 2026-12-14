@extends('layouts.app')
@section('title', $restaurant->name)

@section('content')
@php($canOrder = $restaurant->canAcceptOrders())
@php($isBuyer = auth()->user()?->isPembeli())
<a href="{{ route('home') }}#restoran" class="section-link mb-2"><i class="bi bi-arrow-left" aria-hidden="true"></i> Semua restoran</a>

<section class="resto-hero mb-4">
    <div class="cover" @if($restaurant->logoUrl()) style="background-image: linear-gradient(180deg, rgba(42,27,16,.05), rgba(42,27,16,.35)), url('{{ $restaurant->logoUrl() }}')" @endif></div>
    <div class="body d-flex flex-column flex-md-row gap-3 gap-md-4 align-items-md-start">
        <x-thumb :src="$restaurant->logoUrl()" :name="$restaurant->name" :icon="$menus->keys()->isNotEmpty() ? $menus->first()->first()->category->iconKey() : 'store'" size="xl" style="border: 4px solid #fff" />
        <div class="flex-grow-1 resto-info">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h1 class="h2 mb-0">{{ $restaurant->name }}</h1>
                <span class="chip {{ $restaurant->is_open ? '' : 'closed' }}"><span class="dot"></span>{{ $restaurant->is_open ? 'Buka' : 'Tutup' }}</span>
            </div>
            <p class="text-muted mb-2">{{ $restaurant->description }}</p>
            <div class="d-flex flex-wrap gap-3 small">
                <x-stars :value="$restaurant->reviews_avg_rating" :count="$restaurant->reviews_count" />
                <span><i class="bi bi-clock me-1" aria-hidden="true"></i>{{ $restaurant->hours() }}</span>
                <span><i class="bi bi-geo-alt me-1" aria-hidden="true"></i>{{ $restaurant->address }}</span>
            </div>
        </div>
    </div>
</section>

@unless ($canOrder)
    <div class="alert alert-warning"><i class="bi bi-moon-stars me-1" aria-hidden="true"></i> Restoran sedang tutup. Menu tetap bisa dilihat, tapi belum bisa dipesan.</div>
@endunless

@if ($menus->count() > 1)
    <nav class="menu-tabs mb-3" aria-label="Kategori menu">
        @foreach ($menus as $category => $items)
            <a href="#kat-{{ \Illuminate\Support\Str::slug($category) }}" class="btn btn-sm btn-light">{{ $category }} <span class="text-muted ms-1">{{ $items->count() }}</span></a>
        @endforeach
    </nav>
@endif

<div class="row g-4">
    <div class="col-md-7 col-lg-8">
        @forelse ($menus as $category => $items)
            <section class="card mb-3" id="kat-{{ \Illuminate\Support\Str::slug($category) }}" aria-labelledby="h-{{ \Illuminate\Support\Str::slug($category) }}">
                <div class="card-body">
                    <h2 class="h4 mb-1" id="h-{{ \Illuminate\Support\Str::slug($category) }}">{{ $category }}</h2>
                    @foreach ($items as $menu)
                        <div class="menu-row {{ $menu->is_available ? '' : 'is-soldout' }}" id="menu-{{ $menu->id }}">
                            <div class="d-flex gap-3 align-items-center">
                                <x-thumb :src="$menu->photoUrl()" :name="$menu->name" :icon="$menu->category->iconKey()" />
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold">{{ $menu->name }}</div>
                                    <div class="small text-muted">{{ $menu->description }}</div>
                                    <div class="fw-semibold mt-1">{{ rupiah($menu->price) }}</div>
                                </div>
                                <div class="flex-shrink-0">
                                    @if (! $menu->is_available)
                                        <span class="badge rounded-pill text-bg-secondary">Habis</span>
                                    @elseif (! $canOrder)
                                        <button class="btn btn-sm btn-light" disabled>Tutup</button>
                                    @elseguest
                                        {{-- FR-08: tamu diarahkan ke login lalu kembali ke menu ini --}}
                                        <a href="{{ route('login', ['redirect' => route('restaurants.show', $restaurant).'#menu-'.$menu->id]) }}" class="btn btn-primary btn-round" aria-label="Tambah {{ $menu->name }} ke keranjang">
                                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                        </a>
                                    @elseif ($isBuyer)
                                        <button class="btn btn-primary btn-round" data-bs-toggle="collapse" data-bs-target="#add-{{ $menu->id }}" aria-expanded="false" aria-controls="add-{{ $menu->id }}" aria-label="Tambah {{ $menu->name }} ke keranjang">
                                            <i class="bi bi-plus-lg" aria-hidden="true"></i>
                                        </button>
                                    @endif
                                </div>
                            </div>
                            @if ($isBuyer && $menu->is_available && $canOrder)
                                <form method="POST" action="{{ route('cart.store') }}" class="collapse mt-3" id="add-{{ $menu->id }}">
                                    @csrf
                                    <input type="hidden" name="menu_id" value="{{ $menu->id }}">
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <div class="qty-stepper" data-stepper>
                                            <button type="button" data-step="-1" aria-label="Kurangi">−</button>
                                            <input type="number" name="quantity" value="1" min="1" max="50" class="val border-0 bg-transparent" style="width: 40px" aria-label="Jumlah {{ $menu->name }}">
                                            <button type="button" data-step="1" aria-label="Tambah">+</button>
                                        </div>
                                        <label for="note-{{ $menu->id }}" class="visually-hidden">Catatan untuk {{ $menu->name }}</label>
                                        <input type="text" id="note-{{ $menu->id }}" name="note" maxlength="150" class="form-control flex-grow-1" style="min-width: 160px; width: auto" placeholder="Catatan, mis. tidak pedas">
                                        <button class="btn btn-primary"><i class="bi bi-bag-plus" aria-hidden="true"></i> Masukkan</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="card"><div class="card-body text-muted">Restoran ini belum memiliki menu.</div></div>
        @endforelse
    </div>

    <aside class="col-md-5 col-lg-4">
        <div class="card sticky-summary">
            <div class="card-body">
                <h2 class="h4 mb-3">Ulasan pembeli</h2>
                @forelse ($reviews as $review)
                    <div class="mb-3 pb-3 border-bottom">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="avatar">{{ strtoupper(substr($review->user->name, 0, 1)) }}</span>
                                <strong class="small text-truncate">{{ $review->user->name }}</strong>
                            </div>
                            <x-stars :value="$review->rating" />
                        </div>
                        @if ($review->comment)<div class="small mt-2">{{ $review->comment }}</div>@endif
                        <div class="small text-muted mt-1">{{ $review->created_at->diffForHumans() }}</div>
                    </div>
                @empty
                    <p class="small text-muted mb-0">Belum ada ulasan.</p>
                @endforelse
            </div>
        </div>
    </aside>
</div>
@endsection

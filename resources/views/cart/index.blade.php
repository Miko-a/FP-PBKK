@extends('layouts.app')
@section('title', 'Keranjang')

@section('content')
<div class="d-flex align-items-center gap-2 mb-2">
    <a href="{{ route('home') }}" class="btn btn-icon" aria-label="Kembali belanja"><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
    <h1 class="h2 mb-0">Keranjang <span class="text-muted fs-4">({{ $groups->sum(fn ($g) => $g->items->sum('quantity')) }})</span></h1>
</div>
@include('partials.checkout-steps', ['current' => 1])

@if ($groups->isEmpty())
    <div class="card"><div class="card-body text-center py-5">
        <x-icon name="tray" style="width:56px;height:56px" class="text-muted mb-2" />
        <p class="text-muted">Keranjang Anda masih kosong.</p>
        <a href="{{ route('home') }}" class="btn btn-primary">Cari makanan <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div></div>
@else
<div class="row g-4">
    <div class="col-md-7 col-lg-8">
        @foreach ($groups as $group)
            <section class="card mb-3" aria-label="{{ $group->restaurant->name }}">
                <div class="card-header d-flex justify-content-between align-items-center py-3">
                    <a href="{{ route('restaurants.show', $group->restaurant) }}" class="fw-semibold text-reset text-decoration-none d-flex align-items-center gap-2">
                        <x-icon name="store" style="width:20px;height:20px" class="text-primary" />{{ $group->restaurant->name }}
                    </a>
                    @unless ($group->restaurant->canAcceptOrders())<span class="chip closed"><span class="dot"></span>Tutup</span>@endunless
                </div>
                <div class="card-body py-1">
                    @foreach ($group->items as $item)
                        @php($reason = $item->unavailableReason())
                        <div class="menu-row {{ $reason ? 'is-soldout' : '' }}">
                            <div class="d-flex gap-3">
                                <x-thumb :src="$item->menu->photoUrl()" :name="$item->menu->name" :icon="$item->menu->category->iconKey()" />
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between gap-2">
                                        <span class="fw-semibold">{{ $item->menu->name }}</span>
                                        <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-icon btn-sm" style="width:36px;height:36px;min-height:36px" aria-label="Hapus {{ $item->menu->name }}"><i class="bi bi-trash3" aria-hidden="true"></i></button>
                                        </form>
                                    </div>
                                    <div class="small text-muted">{{ rupiah($item->menu->price) }}</div>
                                    @if ($reason)<span class="badge text-bg-danger mt-1">{{ $reason }}: tidak bisa di-checkout</span>@endif
                                    <form method="POST" action="{{ route('cart.update', $item) }}" class="d-flex flex-wrap align-items-center gap-2 mt-2">
                                        @csrf @method('PATCH')
                                        <div class="qty-stepper" data-stepper data-autosubmit>
                                            <button type="button" data-step="-1" aria-label="Kurangi {{ $item->menu->name }}" @disabled($item->quantity <= 1)>−</button>
                                            <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="50" class="val border-0 bg-transparent" style="width: 40px" aria-label="Jumlah {{ $item->menu->name }}">
                                            <button type="button" data-step="1" aria-label="Tambah {{ $item->menu->name }}">+</button>
                                        </div>
                                        <label for="note-{{ $item->id }}" class="visually-hidden">Catatan</label>
                                        <input type="text" id="note-{{ $item->id }}" name="note" value="{{ $item->note }}" maxlength="150" class="form-control form-control-sm flex-grow-1" style="min-width: 140px; width: auto; min-height: 36px" placeholder="Catatan (opsional)">
                                        <button class="btn btn-sm btn-light">Simpan</button>
                                        <span class="ms-auto fw-semibold">{{ rupiah($item->lineTotal()) }}</span>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="card-footer d-flex justify-content-between py-3"><span class="text-muted">Subtotal</span><strong>{{ rupiah($group->subtotal) }}</strong></div>
            </section>
        @endforeach
    </div>
    <aside class="col-md-5 col-lg-4">
        <div class="card sticky-summary">
            <div class="card-body p-4">
                <h2 class="h4 mb-3">Ringkasan</h2>
                @foreach ($groups as $group)
                    <div class="summary-row"><span class="text-truncate me-2">{{ $group->restaurant->name }}</span><span>{{ rupiah($group->subtotal) }}</span></div>
                @endforeach
                <hr>
                <div class="summary-total mb-4"><span>Total</span><span>{{ rupiah($total) }}</span></div>
                @if ($canCheckout)
                    <a href="{{ route('checkout.create') }}" class="btn btn-primary w-100">Lanjut ke checkout <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                @else
                    <button class="btn btn-primary w-100" disabled>Lanjut ke checkout</button>
                    <div class="small text-danger mt-2">Hapus dulu item yang ditandai merah.</div>
                @endif
            </div>
        </div>
    </aside>
</div>
@endif
@endsection

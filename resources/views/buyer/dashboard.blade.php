@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<x-page-header :title="'Halo, '.auth()->user()->name.'!'" subtitle="Pantau pesanan yang sedang berjalan.">
    <x-slot:actions><a href="{{ route('home') }}" class="btn btn-primary"><i class="bi bi-search"></i> Pesan makanan</a></x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-md-7 col-lg-8">
        <h2 class="h5 fw-bold mb-3">Pesanan aktif <span class="text-muted fw-normal">({{ $activeOrders->count() }})</span></h2>
        @forelse ($activeOrders as $order)
            <a href="{{ $order->status->value === 'menunggu_pembayaran' ? route('transactions.show', $order->transaction) : route('orders.show', $order) }}" class="card mb-2 text-reset text-decoration-none resto-card">
                <div class="card-body d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold">{{ $order->restaurant->name }}</div>
                        <div class="small text-muted text-truncate">{{ $order->number() }} · {{ $order->items->map(fn ($i) => $i->quantity.'× '.$i->menu_name)->join(', ') }}</div>
                    </div>
                    <x-status-badge :status="$order->status" />
                </div>
            </a>
        @empty
            <div class="card"><div class="card-body text-muted text-center py-4">Tidak ada pesanan yang sedang berjalan.</div></div>
        @endforelse
    </div>
    <div class="col-md-5 col-lg-4">
        <h2 class="h5 fw-bold mb-3">Menunggu rating</h2>
        @forelse ($toReview as $order)
            <a href="{{ route('orders.show', $order) }}" class="card mb-2 text-reset text-decoration-none resto-card">
                <div class="card-body d-flex justify-content-between">
                    <span>{{ $order->restaurant->name }}</span><span class="text-primary fw-semibold"><i class="bi bi-star" aria-hidden="true"></i> Nilai</span>
                </div>
            </a>
        @empty
            <p class="text-muted small">Semua pesanan selesai sudah dinilai. Terima kasih!</p>
        @endforelse
    </div>
</div>
@endsection

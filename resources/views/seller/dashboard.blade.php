@extends('layouts.app')
@section('title', 'Dashboard penjual')

@section('content')
<x-page-header :title="$restaurant->name" :subtitle="'Status: '.$restaurant->status->label().' · Toko '.($restaurant->is_open ? 'buka' : 'tutup')">
    <x-slot:actions>@include('seller._open-toggle')</x-slot:actions>
</x-page-header>
@include('seller._status-banner')

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3"><x-stat label="Pesanan hari ini" :value="$todayOrders" icon="receipt" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Pendapatan hari ini" :value="rupiah($today['revenue'])" icon="cash-coin" tone="success" hint="Pesanan selesai" /></div>
    <div class="col-6 col-lg-3">
        <a href="{{ route('seller.orders.index') }}" class="text-reset text-decoration-none">
            <x-stat label="Menunggu konfirmasi" :value="$waiting" icon="hourglass-split" tone="warning" />
        </a>
    </div>
    <div class="col-6 col-lg-3"><x-stat label="Menu habis" :value="$soldOut->count()" icon="x-octagon" tone="danger" /></div>
</div>

<div class="row g-4">
    <div class="col-md-7 col-lg-8">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-2">
                    <h2 class="h6 fw-bold">Penjualan 7 hari terakhir</h2>
                    <strong>{{ rupiah($week['revenue']) }}</strong>
                </div>
                @include('partials.chart', ['id' => 'weekChart', 'series' => $week['daily']])
            </div>
        </div>
    </div>
    <div class="col-md-5 col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="h6 fw-bold">Menu habis</h2>
                @forelse ($soldOut as $menu)
                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                        <span class="small">{{ $menu->name }}</span>
                        <form method="POST" action="{{ route('seller.menus.toggle', $menu) }}">@csrf @method('PATCH')
                            <button class="btn btn-sm btn-outline-success">Tersedia</button>
                        </form>
                    </div>
                @empty
                    <p class="small text-muted mb-0">Semua menu tersedia.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

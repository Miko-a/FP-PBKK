@extends('layouts.app')
@section('title', 'Dashboard admin')

@section('content')
<x-page-header title="Dashboard super admin" subtitle="Ringkasan aktivitas platform." />

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <a href="{{ route('admin.restaurants.index', ['status' => 'pending']) }}" class="text-reset text-decoration-none">
            <x-stat label="Menunggu approval" :value="$pending->count()" icon="hourglass-split" tone="warning" />
        </a>
    </div>
    <div class="col-6 col-lg-3"><x-stat label="Transaksi bulan ini" :value="rupiah($month['transactionTotal'])" icon="cash-stack" tone="success" :hint="$month['transactionCount'].' transaksi dibayar'" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Pembeli" :value="$report['buyers']" icon="people" tone="info" /></div>
    <div class="col-6 col-lg-3"><x-stat label="Penjual" :value="$report['sellers']" icon="shop" /></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <div class="d-flex justify-content-between mb-2">
                <h2 class="h6 fw-bold">Transaksi 7 hari terakhir</h2>
                <strong>{{ rupiah($report['transactionTotal']) }}</strong>
            </div>
            @include('partials.chart', ['id' => 'adminChart', 'series' => $report['daily']])
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold mb-3">Pendaftaran restoran baru</h2>
            @forelse ($pending as $restaurant)
                <div class="border rounded p-3 mb-2">
                    <div class="fw-semibold">{{ $restaurant->name }}</div>
                    <div class="small text-muted">{{ $restaurant->owner->name }} · {{ $restaurant->address }}</div>
                    <div class="d-flex gap-2 mt-2">
                        <form method="POST" action="{{ route('admin.restaurants.approve', $restaurant) }}">@csrf @method('PATCH')
                            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Setujui</button>
                        </form>
                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#reject-{{ $restaurant->id }}">Tolak</button>
                    </div>
                    @include('admin._reject-form')
                </div>
            @empty
                <p class="small text-muted mb-0">Tidak ada pendaftaran yang menunggu.</p>
            @endforelse
        </div></div>
    </div>
</div>
@endsection

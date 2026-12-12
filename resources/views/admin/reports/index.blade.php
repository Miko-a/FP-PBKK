@extends('layouts.app')
@section('title', 'Laporan platform')

@section('content')
<x-page-header title="Laporan platform">
    <x-slot:actions>@include('partials.period-filter')</x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-xl-3"><x-stat label="Total transaksi dibayar" :value="rupiah($report['transactionTotal'])" icon="cash-stack" tone="success" :hint="$report['transactionCount'].' transaksi'" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Jumlah pesanan" :value="$report['orders']" icon="receipt" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Pembeli terdaftar" :value="$report['buyers']" icon="people" tone="info" /></div>
    <div class="col-6 col-xl-3"><x-stat label="Penjual terdaftar" :value="$report['sellers']" icon="shop" tone="warning" /></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">Transaksi per hari</h2>
            @include('partials.chart', ['id' => 'platformChart', 'series' => $report['daily']])
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">Restoran dengan penjualan tertinggi</h2>
            <div class="table-responsive"><table class="table table-sm mb-0 report-table">
                <thead><tr><th class="d-none d-sm-table-cell">#</th><th>Restoran</th><th class="text-end">Pesanan</th><th class="text-end">Penjualan</th></tr></thead>
                <tbody>
                @forelse ($report['topRestaurants'] as $i => $row)
                    <tr><td class="d-none d-sm-table-cell">{{ $i + 1 }}</td><td>{{ $row->name }}</td><td class="text-end">{{ $row->order_count }}</td><td class="text-end text-nowrap">{{ rupiah($row->revenue) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">Belum ada penjualan.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div></div>
    </div>
</div>
@endsection

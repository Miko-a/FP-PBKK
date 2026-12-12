@extends('layouts.app')
@section('title', 'Laporan penjualan')

@section('content')
<x-page-header title="Laporan penjualan" subtitle="Dihitung dari pesanan berstatus Selesai.">
    <x-slot:actions>@include('partials.period-filter')</x-slot:actions>
</x-page-header>

<div class="row g-3 mb-4">
    <div class="col-md-4"><x-stat label="Total pendapatan" :value="rupiah($report['revenue'])" icon="cash-coin" tone="success" /></div>
    <div class="col-6 col-md-4"><x-stat label="Pesanan selesai" :value="$report['orders']" icon="bag-check" /></div>
    <div class="col-6 col-md-4"><x-stat label="Pesanan dibatalkan" :value="$report['cancelled']" icon="x-circle" tone="danger" /></div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">Pendapatan per hari</h2>
            @include('partials.chart', ['id' => 'reportChart', 'series' => $report['daily']])
        </div></div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100"><div class="card-body">
            <h2 class="h6 fw-bold">Menu terlaris</h2>
            <div class="table-responsive"><table class="table table-sm mb-0 report-table">
                <thead><tr><th class="d-none d-sm-table-cell">#</th><th>Menu</th><th class="text-end">Terjual</th><th class="text-end">Pendapatan</th></tr></thead>
                <tbody>
                @forelse ($report['topMenus'] as $i => $row)
                    <tr><td class="d-none d-sm-table-cell">{{ $i + 1 }}</td><td>{{ $row->menu_name }}</td><td class="text-end">{{ $row->qty }}</td><td class="text-end text-nowrap">{{ rupiah($row->revenue) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">Belum ada penjualan di periode ini.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div></div>
    </div>
</div>
@endsection

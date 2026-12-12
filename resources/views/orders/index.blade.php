@extends('layouts.app')
@section('title', 'Pesanan saya')

@section('content')
<x-page-header title="Pesanan saya" subtitle="Riwayat transaksi dan status setiap pesanan per restoran." />

@forelse ($transactions as $trx)
    <div class="card mb-3">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <span class="fw-bold">{{ $trx->code }}</span>
                <span class="small text-muted ms-2">{{ $trx->created_at->translatedFormat('d M Y, H:i') }}</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <x-status-badge :status="$trx->payment_status" />
                <strong>{{ rupiah($trx->total_amount) }}</strong>
            </div>
        </div>
        <div class="list-group list-group-flush">
            @foreach ($trx->orders as $order)
                <a href="{{ route('orders.show', $order) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold text-truncate">{{ $order->restaurant->name }}</div>
                        <div class="small text-muted">{{ $order->number() }} · {{ $order->order_type->label() }}{{ $order->table_number ? ' meja '.$order->table_number : '' }}</div>
                    </div>
                    <div class="text-end">
                        <x-status-badge :status="$order->status" />
                        @if ($order->status->value === 'selesai' && ! $order->review)<div class="small text-primary">Beri rating</div>@endif
                    </div>
                </a>
            @endforeach
        </div>
        @if ($trx->isPending())
            <div class="card-footer bg-white"><a href="{{ route('transactions.show', $trx) }}" class="btn btn-sm btn-primary">Lanjutkan pembayaran</a></div>
        @endif
    </div>
@empty
    <div class="card"><div class="card-body text-center py-5 text-muted">
        <i class="bi bi-receipt fs-1 d-block mb-2"></i>Belum ada pesanan. <a href="{{ route('home') }}">Mulai pesan</a>
    </div></div>
@endforelse
{{ $transactions->links() }}
@endsection

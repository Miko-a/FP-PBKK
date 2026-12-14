@extends('layouts.app')
@section('title', 'Pesanan masuk')

@section('content')
<x-page-header title="Pesanan masuk" subtitle="Hanya pesanan yang sudah dibayar yang tampil di sini." />

<ul class="nav nav-pills mb-3">
    @foreach (['aktif' => 'Aktif', 'riwayat' => 'Riwayat', 'semua' => 'Semua'] as $key => $label)
        <li class="nav-item"><a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('seller.orders.index', ['tab' => $key]) }}">{{ $label }}</a></li>
    @endforeach
</ul>

<div class="row g-3">
@forelse ($orders as $order)
    <div class="col-md-6 col-xl-4 col-xxl-3">
        <div class="card h-100 {{ $order->status->value === 'menunggu_konfirmasi' ? 'border-warning border-2' : '' }}">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <strong>{{ $order->number() }}</strong>
                <x-status-badge :status="$order->status" />
            </div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge text-bg-dark"><i class="bi bi-{{ $order->order_type->value === 'dine_in' ? 'cup-hot' : 'bag' }}"></i> {{ $order->order_type->label() }}</span>
                    @if ($order->table_number)<span class="badge text-bg-primary">Meja {{ $order->table_number }}</span>@endif
                    <span class="small text-muted">{{ $order->transaction->user->name }} · {{ $order->created_at->format('H:i') }}</span>
                </div>
                <ul class="list-unstyled small mb-2">
                    @foreach ($order->items as $item)
                        <li><strong>{{ $item->quantity }}×</strong> {{ $item->menu_name }}
                            @if ($item->note)<div class="text-danger ms-3"><i class="bi bi-chat-left-text"></i> {{ $item->note }}</div>@endif
                        </li>
                    @endforeach
                </ul>
                <div class="fw-bold">{{ rupiah($order->subtotal) }}</div>
                @if ($order->cancel_reason)<div class="small text-danger mt-1">{{ $order->cancel_reason }}</div>@endif
            </div>
            @if ($order->status->isActive())
                <div class="card-footer bg-white">
                    @if ($order->status->value === 'menunggu_konfirmasi')
                        <div class="d-flex gap-2">
                            <form method="POST" action="{{ route('seller.orders.accept', $order) }}" class="flex-grow-1">@csrf @method('PATCH')
                                <button class="btn btn-success w-100"><i class="bi bi-check-lg"></i> Terima</button>
                            </form>
                            <button class="btn btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#reject-{{ $order->id }}">Tolak</button>
                        </div>
                        <form method="POST" action="{{ route('seller.orders.reject', $order) }}" class="collapse mt-2 {{ $errors->has('reason') && old('order_id') == $order->id ? 'show' : '' }}" id="reject-{{ $order->id }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="order_id" value="{{ $order->id }}">
                            <input name="reason" class="form-control form-control-sm mb-2 @if($errors->has('reason') && old('order_id') == $order->id) is-invalid @endif" placeholder="Alasan penolakan, mis. bahan habis">
                            @if ($errors->has('reason') && old('order_id') == $order->id)<div class="invalid-feedback d-block mb-2">{{ $errors->first('reason') }}</div>@endif
                            <button class="btn btn-sm btn-danger w-100">Tolak pesanan (refund simulasi)</button>
                        </form>
                    @elseif ($next = $order->status->next())
                        <form method="POST" action="{{ route('seller.orders.advance', $order) }}">@csrf @method('PATCH')
                            <button class="btn btn-primary w-100">Tandai {{ $next->label() }} <i class="bi bi-arrow-right"></i></button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="col-12"><div class="card"><div class="card-body text-center text-muted py-5">
        <i class="bi bi-inbox fs-1 d-block mb-2"></i>Belum ada pesanan di tab ini.
    </div></div></div>
@endforelse
</div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection

@push('scripts')
<script>
    // Muat ulang daftar saat ada pesanan baru agar penjual tidak perlu refresh manual.
    document.addEventListener('notifications:new', () => setTimeout(() => location.reload(), 1500));
</script>
@endpush

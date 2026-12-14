@extends('layouts.app')
@section('title', 'Pembayaran '.$transaction->code)

@section('content')
@php($status = $transaction->payment_status->value)
<div class="row justify-content-center">
    <div class="col-lg-8 col-xxl-6">
        @include('partials.checkout-steps', ['current' => $status === 'paid' ? 4 : 3])

        <div class="card mb-4">
            <div class="card-body p-4 p-md-5 text-center">
                @if ($status === 'paid')
                    <div class="success-badge mb-4"><i class="bi bi-check-lg" aria-hidden="true"></i></div>
                    <h1 class="mb-2">Pesanan Dibuat!</h1>
                    <p class="text-muted mb-4">Terima kasih. Pembayaran{{ $transaction->payment_method ? ' via '.str_replace('_', ' ', $transaction->payment_method) : '' }} diterima dan pesanan sudah diteruskan ke {{ $transaction->orders->count() }} restoran.</p>
                    <div class="panel d-inline-block px-4 py-3 mb-4">
                        <div class="small text-muted">Total dibayar</div>
                        <div class="fs-4 fw-bold">{{ rupiah($transaction->total_amount) }}</div>
                    </div>
                    <div><a href="{{ route('orders.index') }}" class="btn btn-primary px-4">Lacak pesanan <i class="bi bi-arrow-right" aria-hidden="true"></i></a></div>
                    <p class="script fs-3 mt-4 mb-0 text-primary">Selamat menikmati!</p>
                @elseif ($status === 'failed')
                    <div class="success-badge mb-4" style="background:#f3d4cc;color:#8a1f1f;box-shadow:0 0 0 10px rgba(214,69,47,.12)"><i class="bi bi-x-lg" aria-hidden="true"></i></div>
                    <h1 class="mb-2">Pembayaran Gagal</h1>
                    <p class="text-muted mb-4">Pembayaran gagal atau kedaluwarsa, jadi semua pesanan dalam transaksi ini dibatalkan.</p>
                    <a href="{{ route('home') }}" class="btn btn-primary px-4">Pesan lagi</a>
                @else
                    <div class="small text-muted">Kode transaksi</div>
                    <div class="fw-semibold mb-3">{{ $transaction->code }}</div>
                    <div class="text-muted">Total pembayaran</div>
                    <div class="display-6 fw-bold mb-2">{{ rupiah($transaction->total_amount) }}</div>
                    <p class="text-muted mb-4">
                        Bayar sebelum <strong>{{ $transaction->expired_at->translatedFormat('H:i') }}</strong>
                        (<span id="countdown" data-deadline="{{ $transaction->expired_at->toIso8601String() }}" aria-live="off">--:--</span> lagi)
                    </p>
                    @if ($snapError)
                        <div class="alert alert-warning text-start"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ $snapError }}</div>
                    @else
                        <button id="payButton" class="btn btn-primary btn-lg w-100 mb-2"><i class="bi bi-qr-code-scan" aria-hidden="true"></i> Bayar sekarang</button>
                    @endif
                    <form method="POST" action="{{ route('transactions.check', $transaction) }}" id="checkForm">
                        @csrf
                        <button class="btn btn-light w-100"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Cek status pembayaran</button>
                    </form>
                    <p class="small text-muted mt-3 mb-0">Mode Sandbox: gunakan simulator Midtrans, tidak ada uang sungguhan yang berpindah.</p>
                @endif
            </div>
        </div>

        <h2 class="h4 mb-3">Pesanan dalam transaksi ini</h2>
        @foreach ($transaction->orders as $order)
            <a href="{{ route('orders.show', $order) }}" class="card resto-card mb-2">
                <div class="card-body d-flex justify-content-between align-items-center gap-2">
                    <div class="min-w-0">
                        <div class="fw-semibold">{{ $order->restaurant->name }}</div>
                        <div class="small text-muted">{{ $order->number() }} · {{ $order->order_type->label() }}{{ $order->table_number ? ' meja '.$order->table_number : '' }} · {{ $order->items->sum('quantity') }} item</div>
                    </div>
                    <div class="text-end">
                        <x-status-badge :status="$order->status" />
                        <div class="fw-semibold mt-1">{{ rupiah($order->subtotal) }}</div>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
</div>
@endsection

@push('scripts')
@if ($transaction->isPending() && ! $snapError)
    <script src="{{ $midtrans->snapJsUrl() }}" data-client-key="{{ $midtrans->clientKey() }}"></script>
    <script>
        const checkForm = document.getElementById('checkForm');
        document.getElementById('payButton').addEventListener('click', () => {
            window.snap.pay(@json($transaction->snap_token), {
                // Setelah bayar di simulator, langsung tarik status dari API Midtrans (cadangan bila webhook tidak sampai ke localhost).
                onSuccess: () => checkForm.submit(),
                onPending: () => checkForm.submit(),
                onError: () => checkForm.submit(),
            });
        });
    </script>
@endif
<script>
    const cd = document.getElementById('countdown');
    if (cd) {
        const deadline = new Date(cd.dataset.deadline).getTime();
        const tick = () => {
            const left = Math.max(0, Math.floor((deadline - Date.now()) / 1000));
            cd.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
            if (left === 0) { clearInterval(timer); setTimeout(() => location.reload(), 1500); }
        };
        const timer = setInterval(tick, 1000);
        tick();
    }
</script>
@endpush

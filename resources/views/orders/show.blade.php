@extends('layouts.app')
@section('title', $order->number())

@section('content')
<?php
    $steps = [
        ['menunggu_pembayaran', 'Menunggu pembayaran', 'Selesaikan pembayaran dalam 15 menit'],
        ['menunggu_konfirmasi', 'Pesanan dikonfirmasi', 'Pembayaran diterima, menunggu restoran'],
        ['diproses', 'Sedang disiapkan', 'Restoran sedang memasak pesananmu'],
        ['siap', $order->order_type->value === 'dine_in' ? 'Siap diantar ke meja' : 'Siap diambil', $order->table_number ? 'Meja '.$order->table_number : 'Ambil di kasir restoran'],
        ['selesai', 'Selesai', 'Selamat menikmati!'],
    ];
    $current = array_search($order->status->value, array_column($steps, 0));
?>
<a href="{{ route('orders.index') }}" class="section-link mb-2"><i class="bi bi-arrow-left" aria-hidden="true"></i> Pesanan saya</a>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-4">
                    <div>
                        <h1 class="h2 mb-0">Lacak Pesanan</h1>
                        <div class="text-muted small">{{ $order->restaurant->name }} · {{ $order->number() }} · {{ $order->created_at->translatedFormat('d M Y, H:i') }}</div>
                    </div>
                    <span id="orderStatus" data-url="{{ route('orders.status', $order) }}"><x-status-badge :status="$order->status" class="fs-6" /></span>
                </div>

                @if ($order->status->value === 'dibatalkan')
                    <div class="alert alert-danger mb-0"><i class="bi bi-x-circle me-1" aria-hidden="true"></i>Pesanan dibatalkan. {{ $order->cancel_reason }}</div>
                @else
                    <ol class="track">
                        @foreach ($steps as $i => [$value, $label, $desc])
                            @php($state = $i < $current || $order->status->value === 'selesai' ? 'done' : ($i === $current ? 'current' : 'pending'))
                            <li class="{{ $state }}" @if($state === 'current') aria-current="step" @endif>
                                <span class="dot"><i class="bi bi-check-lg" aria-hidden="true"></i></span>
                                <div class="label">{{ $label }}</div>
                                <div class="desc">{{ $desc }}</div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>
        </div>

        @if ($order->status->isActive() && $order->status->value !== 'menunggu_pembayaran')
            <div class="panel d-flex align-items-center gap-3 p-3">
                <span class="perk-icon"><x-icon name="bell" /></span>
                <div class="small"><strong class="d-block">Halaman ini diperbarui otomatis</strong>Kamu juga akan mendapat pop-up saat status berubah.</div>
            </div>
        @endif
    </div>

    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-body p-4">
                <h2 class="h4">Detail pesanan</h2>
                <p class="mb-3">
                    <span class="chip"><i class="bi bi-{{ $order->order_type->value === 'dine_in' ? 'cup-hot' : 'bag' }}" aria-hidden="true"></i>{{ $order->order_type->label() }}</span>
                    @if ($order->table_number)<span class="chip">Meja {{ $order->table_number }}</span>@endif
                </p>
                @foreach ($order->items as $item)
                    <div class="d-flex justify-content-between gap-2 py-2 border-bottom">
                        <div>
                            <div>{{ $item->quantity }}× {{ $item->menu_name }}</div>
                            @if ($item->note)<div class="small text-muted">Catatan: {{ $item->note }}</div>@endif
                        </div>
                        <div class="text-nowrap">{{ rupiah($item->lineTotal()) }}</div>
                    </div>
                @endforeach
                <div class="summary-total pt-3"><span>Subtotal</span><span>{{ rupiah($order->subtotal) }}</span></div>
            </div>
        </div>

        @if ($order->review)
            <div class="card">
                <div class="card-body p-4">
                    <h2 class="h4">Ulasan Anda</h2>
                    <x-stars :value="$order->review->rating" class="fs-5" />
                    @if ($order->review->comment)<p class="mb-0 mt-2">{{ $order->review->comment }}</p>@endif
                </div>
            </div>
        @elseif ($order->status->value === 'selesai')
            <div class="card border-primary">
                <div class="card-body p-4">
                    <h2 class="h4">Beri rating</h2>
                    <form method="POST" action="{{ route('reviews.store', $order) }}" novalidate>
                        @csrf
                        <fieldset class="mb-2">
                            <legend class="visually-hidden">Rating 1 sampai 5 bintang</legend>
                            <div class="rating-input">
                                @for ($i = 5; $i >= 1; $i--)
                                    <input type="radio" name="rating" id="star{{ $i }}" value="{{ $i }}" @checked(old('rating') == $i)>
                                    <label for="star{{ $i }}" title="{{ $i }} bintang"><i class="bi bi-star-fill" aria-hidden="true"></i><span class="visually-hidden">{{ $i }} bintang</span></label>
                                @endfor
                            </div>
                        </fieldset>
                        @error('rating')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                        <label for="comment" class="visually-hidden">Ulasan</label>
                        <textarea id="comment" name="comment" rows="3" maxlength="500" class="form-control mb-3 @error('comment') is-invalid @enderror" placeholder="Ceritakan pengalamanmu (opsional)">{{ old('comment') }}</textarea>
                        <button class="btn btn-primary w-100">Kirim ulasan</button>
                    </form>
                </div>
            </div>
        @endif
        <a href="{{ route('transactions.show', $order->transaction) }}" class="section-link mt-2">Lihat transaksi {{ $order->transaction->code }} <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
</div>
@endsection

@push('scripts')
@if ($order->status->isActive())
<script>
    // Saat ada notifikasi baru, muat ulang halaman jika status pesanan ini berubah (FR-25).
    const holder = document.getElementById('orderStatus');
    const initial = @json($order->status->value);
    document.addEventListener('notifications:new', async () => {
        const res = await fetch(holder.dataset.url, { headers: { Accept: 'application/json' } });
        if (res.ok && (await res.json()).status !== initial) location.reload();
    });
</script>
@endif
@endpush

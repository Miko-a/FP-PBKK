@extends('layouts.app')
@section('title', 'Checkout')

@section('content')
<div class="d-flex align-items-center gap-2 mb-2">
    <a href="{{ route('cart.index') }}" class="btn btn-icon" aria-label="Kembali ke keranjang"><i class="bi bi-arrow-left" aria-hidden="true"></i></a>
    <h1 class="h2 mb-0">Checkout</h1>
</div>
@include('partials.checkout-steps', ['current' => 2])

<form method="POST" action="{{ route('checkout.store') }}" novalidate>
    @csrf
    <div class="row g-4">
        <div class="col-md-7 col-lg-8">
            <p class="text-muted">Pilih dine-in atau takeaway untuk setiap restoran.</p>
            @foreach ($groups as $restaurantId => $group)
                @php($type = old("orders.$restaurantId.order_type", 'dine_in'))
                @php($tableError = $errors->first("orders.$restaurantId.table_number"))
                <fieldset class="card mb-3" data-group>
                    <legend class="card-header d-flex align-items-center gap-2 py-3 fs-6 fw-semibold mb-0">
                        <x-icon name="store" style="width:20px;height:20px" class="text-primary" />{{ $group->restaurant->name }}
                    </legend>
                    <div class="card-body">
                        <ul class="list-unstyled small mb-3">
                            @foreach ($group->items as $item)
                                <li class="d-flex justify-content-between gap-2 mb-1">
                                    <span>{{ $item->quantity }}× {{ $item->menu->name }} @if($item->note)<em class="text-muted">— {{ $item->note }}</em>@endif</span>
                                    <span class="text-nowrap">{{ rupiah($item->lineTotal()) }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <div class="type-toggle" role="radiogroup" aria-label="Tipe pesanan {{ $group->restaurant->name }}">
                                    <div>
                                        <input type="radio" class="visually-hidden" name="orders[{{ $restaurantId }}][order_type]" id="dine-{{ $restaurantId }}" value="dine_in" @checked($type === 'dine_in') data-type>
                                        <label for="dine-{{ $restaurantId }}" class="w-100"><i class="bi bi-cup-hot" aria-hidden="true"></i> Dine-in</label>
                                    </div>
                                    <div>
                                        <input type="radio" class="visually-hidden" name="orders[{{ $restaurantId }}][order_type]" id="take-{{ $restaurantId }}" value="takeaway" @checked($type === 'takeaway') data-type>
                                        <label for="take-{{ $restaurantId }}" class="w-100"><i class="bi bi-bag" aria-hidden="true"></i> Takeaway</label>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5" data-table @if($type !== 'dine_in') hidden @endif>
                                <div class="field-box {{ $tableError ? 'is-invalid' : '' }}">
                                    <label for="table-{{ $restaurantId }}">Nomor meja</label>
                                    <input type="text" id="table-{{ $restaurantId }}" name="orders[{{ $restaurantId }}][table_number]" value="{{ old("orders.$restaurantId.table_number") }}" maxlength="10" placeholder="mis. 12"
                                           @if($tableError) aria-invalid="true" aria-describedby="table-err-{{ $restaurantId }}" @endif>
                                </div>
                                @if ($tableError)<div class="small text-danger mt-1" id="table-err-{{ $restaurantId }}">{{ $tableError }}</div>@endif
                            </div>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between py-3"><span class="text-muted">Subtotal</span><strong>{{ rupiah($group->subtotal) }}</strong></div>
                </fieldset>
            @endforeach
        </div>
        <aside class="col-md-5 col-lg-4">
            <div class="card sticky-summary">
                <div class="card-body p-4">
                    <h2 class="h4 mb-3">Total bayar</h2>
                    @foreach ($groups as $group)
                        <div class="summary-row"><span class="text-truncate me-2">{{ $group->restaurant->name }}</span><span>{{ rupiah($group->subtotal) }}</span></div>
                    @endforeach
                    <hr>
                    <div class="summary-total mb-2"><span>Total</span><span>{{ rupiah($total) }}</span></div>
                    <p class="small text-muted mb-4">Satu pembayaran untuk {{ $groups->count() }} restoran. Batas waktu bayar {{ config('services.midtrans.expiry_minutes') }} menit.</p>
                    <button class="btn btn-primary w-100">Lanjut ke pembayaran <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </div>
            </div>
        </aside>
    </div>
</form>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-group]').forEach(group => {
        const table = group.querySelector('[data-table]');
        group.querySelectorAll('[data-type]').forEach(radio => radio.addEventListener('change', () => {
            table.hidden = radio.value !== 'dine_in';
            if (!table.hidden) table.querySelector('input').focus();
        }));
    });
</script>
@endpush

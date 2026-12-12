{{-- Stepper alur pemesanan. $current: 1 = keranjang, 2 = detail pesanan, 3 = pembayaran --}}
<ol class="stepper list-unstyled mb-4" aria-label="Langkah pemesanan">
    @foreach ([1 => 'Keranjang', 2 => 'Detail pesanan', 3 => 'Pembayaran'] as $n => $label)
        @if ($n > 1)<li class="line" aria-hidden="true"></li>@endif
        <li class="step {{ $n < $current ? 'done' : ($n === $current ? 'current' : '') }}" @if($n === $current) aria-current="step" @endif>
            <span class="num">@if($n < $current)<i class="bi bi-check-lg" aria-hidden="true"></i>@else{{ $n }}@endif</span>{{ $label }}
        </li>
    @endforeach
</ol>

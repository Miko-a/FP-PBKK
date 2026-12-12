@props(['value' => 0, 'count' => null, 'compact' => false])
@php($v = (float) $value)
<span {{ $attributes->merge(['class' => 'stars text-nowrap']) }} aria-label="Rating {{ $v ? number_format($v, 1, ',', '.') : 'belum ada' }} dari 5">
    @unless ($compact)
        @for ($i = 1; $i <= 5; $i++)
            <i class="bi {{ $v >= $i ? 'bi-star-fill' : ($v >= $i - 0.5 ? 'bi-star-half' : 'bi-star-fill empty') }}" aria-hidden="true"></i>
        @endfor
    @else
        <i class="bi bi-star-fill" aria-hidden="true"></i>
    @endunless
    <span class="val">{{ $v ? number_format($v, 1, ',', '.') : 'Baru' }}</span>
    @if (! is_null($count) && $v)<span class="cnt">({{ $count }})</span>@endif
</span>

@props(['src' => null, 'name' => '', 'icon' => 'makanan', 'size' => 'md'])
@php($hue = 18 + crc32($name) % 30)
@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" {{ $attributes->merge(['class' => 'thumb thumb-'.$size]) }} loading="lazy">
@else
    <div {{ $attributes->merge(['class' => 'thumb thumb-'.$size.' thumb-placeholder']) }} style="--hue: {{ $hue }}" role="img" aria-label="{{ $name }}">
        <span class="ph-icon"><x-icon :name="$icon" /></span>
    </div>
@endif

{{-- Ikon garis SVG (stroke = currentColor). Dekoratif kecuali diberi label. --}}
@props(['name', 'label' => null])
@php
$paths = [
    'logo' => '<path d="M7 3v8a2 2 0 0 0 2 2v8"/><path d="M5 3v5a2 2 0 0 0 2 2h4a2 2 0 0 0 2-2V3"/><path d="M9 3v7"/><path d="M18 21V3c-2 1.5-3 4-3 7v4h3"/>',
    'nasi' => '<path d="M3 12h18a9 8 0 0 1-18 0Z"/><path d="M6 12a6 4.5 0 0 1 12 0"/><path d="M9 4.5c0 1 1 1.5 1 2.5M13 3.5c0 1 1 1.5 1 2.5"/><path d="M8 20.5h8"/>',
    'mie' => '<path d="M3 12h18a9 8 0 0 1-18 0Z"/><path d="M7 12c0-2 1.5-2 1.5-4M11 12c0-2 1.5-2 1.5-4M15 12c0-2 1.5-2 1.5-4"/><path d="m14 2.5-5 8M19 3l-6.5 7.5"/>',
    'ayam' => '<path d="M15.6 3.4a5 5 0 0 1 0 7.1L12.4 13.7 8.3 9.6l3.2-3.2a5 5 0 0 1 4.1-3"/><path d="m8.3 9.6 4.1 4.1"/><path d="m10.3 11.6-4.2 4.2"/><path d="M6.1 15.8a1.8 1.8 0 1 0-2.4 2.5 1.8 1.8 0 1 0 2.5 2.4 1.8 1.8 0 1 0 0-2.5"/>',
    'seafood' => '<path d="M2.5 12c3.2-4.5 9-5.5 13-2.8L20 6v12l-4.5-3.2c-4 2.7-9.8 1.7-13-2.8Z"/><circle cx="8" cy="11" r=".9" fill="currentColor"/><path d="M12 10.5c.7.9.7 2.1 0 3"/>',
    'sayur' => '<path d="M3 12h18a9 8 0 0 1-18 0Z"/><path d="M12 12c-.5-4 2-7 6-7.5.3 4-2.2 7-6 7.5Z"/><path d="M12 12c-1-2.5-3.2-4-6-4 0 2.3 1.8 4 4.5 4"/>',
    'camilan' => '<path d="M5.5 10h13l-1.6 10.5H7.1Z"/><path d="M8 10V3.5M11 10V2.5M14 10V3.5M17 10V5"/><path d="M8.5 14.5c1 1 6 1 7 0"/>',
    'minuman' => '<path d="M6.5 8h11l-1.3 12.5a1.5 1.5 0 0 1-1.5 1.5H9.3a1.5 1.5 0 0 1-1.5-1.5Z"/><path d="M5.5 8h13"/><path d="m12.5 8 1.5-5.5h3"/><path d="M7.4 13h9.2"/>',
    'dessert' => '<path d="M4 13h16v7a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1Z"/><path d="M6 13v-3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v3"/><path d="M4 16.5c2 1.3 4 1.3 6 0s4-1.3 6 0 3 1 4 .5"/><path d="M12 9V6.5"/><path d="M12 4.5c-.6-.6-.6-1.4 0-2 .6.6.6 1.4 0 2Z"/>',
    'makanan' => '<circle cx="12" cy="13" r="8"/><circle cx="12" cy="13" r="4.5"/><path d="M3 4v5M5.5 4v5M3 6.5h2.5M20.5 3v10h-2c0-5 .5-8 2-10Z"/>',
    'bike' => '<circle cx="6" cy="17" r="3"/><circle cx="18" cy="17" r="3"/><path d="M9 17h6l1.5-5H11l-2 5"/><path d="M16.5 12 15 7h-3"/><path d="M4 10h4"/><path d="M15 7h3l1 3"/>',
    'leaf' => '<path d="M5 19c0-8 5-14 15-15-.5 10-6.5 15-14 15Z"/><path d="M5 19 13 11"/>',
    'shield' => '<path d="M12 3 4.5 6v5.5c0 4.5 3.2 8.3 7.5 9.5 4.3-1.2 7.5-5 7.5-9.5V6Z"/><path d="m8.8 12.2 2.3 2.3 4.3-4.6"/>',
    'headset' => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="13.5" width="4" height="6" rx="1.5"/><rect x="17" y="13.5" width="4" height="6" rx="1.5"/><path d="M19 19.5c0 1.4-1.6 2-3.5 2H13"/>',
    'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l1.5 2h-15Z"/><path d="M10 20.5a2 2 0 0 0 4 0"/>',
    'store' => '<path d="M4 9.5 5.5 4h13L20 9.5"/><path d="M4 9.5a2.7 2.7 0 0 0 5.3 0 2.7 2.7 0 0 0 5.4 0 2.7 2.7 0 0 0 5.3 0"/><path d="M5.5 12.5V20h13v-7.5"/><path d="M10 20v-4.5h4V20"/>',
    'tray' => '<path d="M3 17h18"/><path d="M5 17a7 7 0 0 1 14 0"/><path d="M12 8.5V7"/><path d="M10.5 7h3"/>',
];
$svg = $paths[$name] ?? $paths['makanan'];
@endphp
<svg {{ $attributes->merge(['viewBox' => '0 0 24 24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.7', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round']) }}
     @if($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" focusable="false" @endif>{!! $svg !!}</svg>

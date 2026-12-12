@props(['status'])
<span {{ $attributes->merge(['class' => 'badge rounded-pill text-bg-'.$status->color()]) }}>{{ $status->label() }}</span>

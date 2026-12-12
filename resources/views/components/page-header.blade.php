@props(['title', 'subtitle' => null])
<div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">{{ $title }}</h1>
        @if ($subtitle)<p class="text-muted mb-0">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)<div class="d-flex flex-wrap gap-2">{{ $actions }}</div>@endisset
</div>

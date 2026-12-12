@props(['label', 'value', 'icon' => 'graph-up', 'tone' => 'primary', 'hint' => null])
<div class="card stat-card h-100">
    <div class="card-body d-flex gap-3 align-items-center">
        <span class="stat-icon text-{{ $tone }} bg-{{ $tone }}-subtle"><i class="bi bi-{{ $icon }}"></i></span>
        <div class="min-w-0">
            <div class="text-muted small">{{ $label }}</div>
            <div class="fs-4 fw-bold text-truncate">{{ $value }}</div>
            @if ($hint)<div class="small text-muted">{{ $hint }}</div>@endif
        </div>
    </div>
</div>

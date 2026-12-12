@foreach (['success' => 'check-circle', 'error' => 'exclamation-octagon', 'info' => 'info-circle'] as $key => $icon)
    @if (session($key))
        <div class="alert alert-{{ $key === 'error' ? 'danger' : $key }} alert-dismissible fade show d-flex gap-2 align-items-start" role="alert">
            <i class="bi bi-{{ $icon }} mt-1"></i>
            <div>{{ session($key) }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach
@error('cart')
    <div class="alert alert-danger"><i class="bi bi-exclamation-octagon me-1"></i>{{ $message }}</div>
@enderror

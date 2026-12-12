@php($status = $restaurant->status)
@if ($status->value === 'pending')
    <div class="alert alert-warning d-flex gap-2"><i class="bi bi-hourglass-split mt-1"></i>
        <div><strong>Menunggu approval.</strong> Restoran belum tampil di katalog. Sambil menunggu, Anda bisa menyiapkan menu.</div></div>
@elseif ($status->value === 'rejected')
    <div class="alert alert-danger d-flex gap-2"><i class="bi bi-x-octagon mt-1"></i>
        <div><strong>Pendaftaran ditolak.</strong> Alasan: {{ $restaurant->rejection_reason }}
            <a href="{{ route('seller.restaurant.edit') }}" class="alert-link">Perbaiki dan ajukan ulang</a>.</div></div>
@elseif (! $restaurant->is_active)
    <div class="alert alert-danger"><i class="bi bi-slash-circle me-1"></i> Restoran dinonaktifkan oleh super admin dan tidak tampil di katalog.</div>
@endif

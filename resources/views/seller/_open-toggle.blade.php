@if ($restaurant->status->value === 'approved')
    <form method="POST" action="{{ route('seller.restaurant.toggle') }}">
        @csrf @method('PATCH')
        <button class="btn {{ $restaurant->is_open ? 'btn-outline-danger' : 'btn-success' }}"
                data-confirm="{{ $restaurant->is_open ? 'Tutup toko? Pembeli tidak bisa memesan sampai dibuka lagi.' : 'Buka toko sekarang?' }}">
            <i class="bi bi-{{ $restaurant->is_open ? 'door-closed' : 'door-open' }}"></i> {{ $restaurant->is_open ? 'Tutup toko' : 'Buka toko' }}
        </button>
    </form>
@endif

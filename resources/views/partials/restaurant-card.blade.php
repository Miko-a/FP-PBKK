{{-- Kartu restoran gaya katalog. Butuh: withAvg reviews/menus, withCount reviews, menus.category --}}
<a href="{{ route('restaurants.show', $restaurant) }}" class="card resto-card {{ $restaurant->is_open ? '' : 'is-closed' }}">
    <div class="media">
        <x-thumb :src="$restaurant->logoUrl()" :name="$restaurant->name" :icon="$restaurant->iconKey()" size="lg" />
        <span class="chip status-chip {{ $restaurant->is_open ? '' : 'closed' }}"><span class="dot"></span>{{ $restaurant->is_open ? 'Buka' : 'Tutup' }}</span>
    </div>
    <div class="card-body">
        <h3 class="name text-truncate">{{ $restaurant->name }}</h3>
        <div class="cuisine text-truncate mb-2">{{ $restaurant->cuisineLabel() ?: 'Aneka hidangan' }}</div>
        <x-stars :value="$restaurant->reviews_avg_rating" :count="$restaurant->reviews_count" class="mb-2" />
        <div class="d-flex justify-content-between align-items-end gap-2">
            <div class="resto-meta min-w-0">
                <span class="text-truncate"><i class="bi bi-clock" aria-hidden="true"></i>{{ $restaurant->hours() }}</span>
                <span class="text-truncate"><i class="bi bi-cup-hot" aria-hidden="true"></i>Dine-in &amp; takeaway</span>
            </div>
            @php($level = $restaurant->priceLevel())
            <span class="price-level" aria-label="Tingkat harga {{ $level }} dari 3">
                @for ($i = 1; $i <= 3; $i++)<span class="{{ $i > $level ? 'dim' : '' }}">$</span>@endfor
            </span>
        </div>
    </div>
</a>

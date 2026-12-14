{{-- Bingkai halaman auth: belah dua memenuhi layar. Form di kiri, ilustrasi di kanan (≥ 768px). --}}
<div class="auth-split card">
    <div class="auth-form">
        <div class="auth-form-inner">
            {{ $slot }}
        </div>
    </div>
    <div class="auth-side d-none d-md-flex">
        <div class="auth-side-inner">
            <div class="eyebrow mb-2">{{ config('app.name') }}</div>
            <p class="h2 mb-4">Pesan dari banyak restoran, bayar sekali.</p>
            @include('partials.hero-art')
            <ul class="auth-perks list-unstyled mt-4 mb-0">
                <li><x-icon name="store" /> Menu dari banyak restoran dalam satu keranjang</li>
                <li><x-icon name="shield" /> Bayar sekali lewat Midtrans (QRIS, e-wallet, VA)</li>
                <li><x-icon name="bell" /> Pop-up otomatis saat pesanan siap</li>
            </ul>
        </div>
    </div>
</div>

{{-- Bingkai halaman auth: form di kiri, ilustrasi di kanan (desktop). Param: $width (kolom lg) --}}
<div class="row justify-content-center">
    <div class="col-xl-10">
        <div class="card auth-card">
            <div class="row g-0">
                <div class="col-lg-6 p-4 p-md-5">
                    {{ $slot }}
                </div>
                <div class="col-lg-6 auth-side d-none d-lg-flex flex-column justify-content-center p-5">
                    <div class="eyebrow mb-2">{{ config('app.name') }}</div>
                    <p class="h2 mb-4">Pesan dari banyak restoran, bayar sekali.</p>
                    @include('partials.hero-art')
                </div>
            </div>
        </div>
    </div>
</div>

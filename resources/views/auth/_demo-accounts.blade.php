{{-- Akun demo dari DatabaseSeeder. Hanya tampil di APP_ENV=local, tidak di testing/production. --}}
@php
    $demo = [
        ['Super admin', 'admin@pesanyuk.test', 'shield-lock', 'Approval restoran, pengguna, laporan'],
        ['Penjual', 'penjual@pesanyuk.test', 'shop', 'Warung Bu Sri (sudah disetujui)'],
        ['Pembeli', 'pembeli@pesanyuk.test', 'person', 'Pesan & bayar dari banyak restoran'],
    ];
@endphp
<div class="panel p-3 mt-4" aria-labelledby="demoTitle">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <strong id="demoTitle" class="small">Akun demo</strong>
        <span class="small text-muted">password: <code>password</code></span>
    </div>
    <div class="d-grid gap-2">
        @foreach ($demo as [$role, $email, $icon, $desc])
            <button type="button" class="btn btn-light justify-content-start text-start py-2 h-auto w-100 overflow-hidden" style="min-width: 0" data-demo-email="{{ $email }}">
                <i class="bi bi-{{ $icon }} text-primary fs-5" aria-hidden="true"></i>
                <span class="min-w-0 flex-grow-1 overflow-hidden">
                    <span class="d-block fw-semibold small">{{ $role }}</span>
                    <span class="d-block small text-muted text-truncate">{{ $email }} · {{ $desc }}</span>
                </span>
            </button>
        @endforeach
    </div>
    <p class="small text-muted mb-0 mt-2">Ketuk salah satu untuk mengisi form, lalu tekan Masuk.</p>
</div>
@push('scripts')
<script>
    document.querySelectorAll('[data-demo-email]').forEach(btn => btn.addEventListener('click', () => {
        document.getElementById('email').value = btn.dataset.demoEmail;
        document.getElementById('password').value = 'password';
        document.querySelector('form[action$="/login"] button.btn-primary').focus();
    }));
</script>
@endpush

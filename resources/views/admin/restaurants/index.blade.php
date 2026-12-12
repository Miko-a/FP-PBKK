@extends('layouts.app')
@section('title', 'Restoran')

@section('content')
<x-page-header title="Restoran" subtitle="Approval pendaftaran dan pengelolaan restoran." />

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <ul class="nav nav-pills">
        @foreach (['' => 'Semua', 'pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $key => $label)
            <li class="nav-item"><a class="nav-link {{ ($status ?? '') === $key ? 'active' : '' }}" href="{{ route('admin.restaurants.index', array_filter(['status' => $key, 'q' => request('q')])) }}">{{ $label }}</a></li>
        @endforeach
    </ul>
    <form role="search"><input type="hidden" name="status" value="{{ $status }}">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari restoran…">
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-stack align-middle mb-0">
            <thead class="table-light"><tr><th>Restoran</th><th class="d-none d-md-table-cell">Pemilik</th><th>Status</th><th class="d-none d-lg-table-cell">Menu</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($restaurants as $restaurant)
                <tr>
                    <td class="cell-main">
                        <div class="fw-semibold">{{ $restaurant->name }}</div>
                        <div class="small text-muted">{{ $restaurant->address }}</div>
                        @if ($restaurant->rejection_reason)<div class="small text-danger">Alasan: {{ $restaurant->rejection_reason }}</div>@endif
                    </td>
                    <td class="d-none d-md-table-cell small" data-label="Pemilik"><span>{{ $restaurant->owner->name }}<br><span class="text-muted">{{ $restaurant->owner->email }}</span></span></td>
                    <td data-label="Status">
                        <span><x-status-badge :status="$restaurant->status" />
                        @unless ($restaurant->is_active)<span class="badge text-bg-dark">Nonaktif</span>@endunless</span>
                    </td>
                    <td class="d-none d-lg-table-cell" data-label="Menu">{{ $restaurant->menus_count }}</td>
                    <td class="text-end cell-actions" style="min-width: 200px">
                        <div class="d-flex flex-wrap gap-1 justify-content-end">
                            @if ($restaurant->status->value !== 'approved')
                                <form method="POST" action="{{ route('admin.restaurants.approve', $restaurant) }}">@csrf @method('PATCH')
                                    <button class="btn btn-sm btn-success">Setujui</button>
                                </form>
                            @endif
                            @if ($restaurant->status->value === 'pending')
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#reject-{{ $restaurant->id }}">Tolak</button>
                            @endif
                            <form method="POST" action="{{ route('admin.restaurants.toggle', $restaurant) }}">@csrf @method('PATCH')
                                <button class="btn btn-sm {{ $restaurant->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                        data-confirm="{{ $restaurant->is_active ? 'Nonaktifkan' : 'Aktifkan' }} {{ $restaurant->name }}?">
                                    {{ $restaurant->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                        @if ($restaurant->status->value === 'pending')<div class="text-start">@include('admin._reject-form')</div>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Tidak ada restoran.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $restaurants->links() }}</div>
@endsection

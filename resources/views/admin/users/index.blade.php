@extends('layouts.app')
@section('title', 'Pengguna')

@section('content')
<x-page-header title="Pengguna" subtitle="Nonaktifkan akun yang bermasalah." />

<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
    <ul class="nav nav-pills">
        @foreach (['' => 'Semua', 'pembeli' => 'Pembeli', 'penjual' => 'Penjual', 'admin' => 'Admin'] as $key => $label)
            <li class="nav-item"><a class="nav-link {{ ($role ?? '') === $key ? 'active' : '' }}" href="{{ route('admin.users.index', array_filter(['role' => $key, 'q' => request('q')])) }}">{{ $label }}</a></li>
        @endforeach
    </ul>
    <form role="search"><input type="hidden" name="role" value="{{ $role }}">
        <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari nama atau email…">
    </form>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-stack align-middle mb-0">
            <thead class="table-light"><tr><th>Nama</th><th class="d-none d-md-table-cell">Email</th><th>Peran</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @foreach ($users as $user)
                <tr>
                    <td class="cell-main">
                        <div class="fw-semibold">{{ $user->name }}</div>
                        @if ($user->restaurant)<div class="small text-muted">{{ $user->restaurant->name }}</div>@endif
                        
                    </td>
                    <td class="d-none d-md-table-cell text-break" data-label="Email">{{ $user->email }}</td>
                    <td data-label="Peran"><span class="badge text-bg-light border">{{ $user->role->label() }}</span></td>
                    <td data-label="Status"><span class="badge rounded-pill {{ $user->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="text-end cell-actions">
                        @unless ($user->isAdmin())
                            <form method="POST" action="{{ route('admin.users.toggle', $user) }}">@csrf @method('PATCH')
                                <button class="btn btn-sm {{ $user->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                        data-confirm="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}?">
                                    {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection

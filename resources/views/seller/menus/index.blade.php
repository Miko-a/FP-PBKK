@extends('layouts.app')
@section('title', 'Menu')

@section('content')
<x-page-header title="Menu" subtitle="Tambah, ubah, dan tandai menu yang habis.">
    <x-slot:actions><a href="{{ route('seller.menus.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah menu</a></x-slot:actions>
</x-page-header>

<form class="mb-3" role="search">
    <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari menu…">
</form>

<div class="card">
    <div class="table-responsive">
        <table class="table table-stack align-middle mb-0">
            <thead class="table-light"><tr><th>Menu</th><th class="d-none d-md-table-cell">Kategori</th><th>Harga</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($menus as $menu)
                <tr>
                    <td class="cell-main">
                        <div class="d-flex align-items-center gap-2">
                            <x-thumb :src="$menu->photoUrl()" :name="$menu->name" icon="egg-fried" size="sm" />
                            <span class="fw-semibold">{{ $menu->name }}</span>
                        </div>
                    </td>
                    <td class="d-none d-md-table-cell" data-label="Kategori">{{ $menu->category->name }}</td>
                    <td class="text-nowrap" data-label="Harga">{{ rupiah($menu->price) }}</td>
                    <td data-label="Status">
                        <form method="POST" action="{{ route('seller.menus.toggle', $menu) }}">@csrf @method('PATCH')
                            <button class="btn btn-sm toggle-pill {{ $menu->is_available ? 'is-on' : '' }}" aria-pressed="{{ $menu->is_available ? 'true' : 'false' }}" aria-label="{{ $menu->name }}: {{ $menu->is_available ? 'tersedia' : 'habis' }}, ketuk untuk mengubah">
                                <span class="dot" aria-hidden="true"></span>{{ $menu->is_available ? 'Tersedia' : 'Habis' }}
                            </button>
                        </form>
                    </td>
                    <td class="text-end text-nowrap cell-actions">
                        <a href="{{ route('seller.menus.edit', $menu) }}" class="btn btn-sm btn-outline-secondary" aria-label="Ubah"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('seller.menus.destroy', $menu) }}" class="d-inline">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" data-confirm="Hapus menu {{ $menu->name }}?" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada menu.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $menus->links() }}</div>
@endsection

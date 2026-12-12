@extends('layouts.app')
@section('title', 'Kategori')

@section('content')
<x-page-header title="Kategori menu" subtitle="Dipakai oleh semua restoran." />

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card"><div class="card-body">
            <h2 class="h6 fw-bold">Tambah kategori</h2>
            <form method="POST" action="{{ route('admin.categories.store') }}" novalidate>
                @csrf
                <input name="name" value="{{ old('category_id') ? '' : old('name') }}" class="form-control mb-2 @if($errors->has('name') && ! old('category_id')) is-invalid @endif" placeholder="Nama kategori">
                @if ($errors->has('name') && ! old('category_id'))<div class="invalid-feedback d-block mb-2">{{ $errors->first('name') }}</div>@endif
                <button class="btn btn-primary w-100">Tambah</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-stack align-middle mb-0">
                    <thead class="table-light"><tr><th>Nama</th><th>Jumlah menu</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody>
                    @foreach ($categories as $category)
                        <tr>
                            <td class="cell-main" style="min-width: 220px">
                                <form method="POST" action="{{ route('admin.categories.update', $category) }}" class="d-flex gap-2" id="edit-{{ $category->id }}">
                                    @csrf @method('PUT')
                                    <input type="hidden" name="category_id" value="{{ $category->id }}">
                                    <input name="name" value="{{ old('category_id') == $category->id ? old('name') : $category->name }}"
                                           class="form-control form-control-sm @if($errors->has('name') && old('category_id') == $category->id) is-invalid @endif" aria-label="Nama kategori">
                                    <button class="btn btn-sm btn-outline-secondary">Simpan</button>
                                </form>
                                @if ($errors->has('name') && old('category_id') == $category->id)<div class="small text-danger">{{ $errors->first('name') }}</div>@endif
                            </td>
                            <td data-label="Jumlah menu">{{ $category->menus_count }}</td>
                            <td class="text-end cell-actions">
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">@csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" data-confirm="Hapus kategori {{ $category->name }}?" aria-label="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

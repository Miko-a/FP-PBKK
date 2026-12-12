@extends('layouts.app')
@section('title', $menu->exists ? 'Ubah menu' : 'Tambah menu')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <a href="{{ route('seller.menus.index') }}" class="section-link"><i class="bi bi-arrow-left" aria-hidden="true"></i> Daftar menu</a>
        <div class="card mt-2">
            <div class="card-body p-4">
                <h1 class="h4 fw-bold mb-4">{{ $menu->exists ? 'Ubah menu' : 'Tambah menu' }}</h1>
                <form method="POST" action="{{ $menu->exists ? route('seller.menus.update', $menu) : route('seller.menus.store') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @if ($menu->exists) @method('PUT') @endif
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="name" class="form-label">Nama menu</label>
                            <input id="name" name="name" value="{{ old('name', $menu->name) }}" class="form-control @error('name') is-invalid @enderror">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label for="category_id" class="form-label">Kategori</label>
                            <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                <option value="">Pilih kategori</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(old('category_id', $menu->category_id) == $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-5">
                            <label for="price" class="form-label">Harga</label>
                            <div class="input-group has-validation">
                                <span class="input-group-text">Rp</span>
                                <input type="number" id="price" name="price" value="{{ old('price', $menu->price) }}" class="form-control @error('price') is-invalid @enderror" min="1" step="500">
                                @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="col-md-7">
                            <label for="photo" class="form-label">Foto <span class="text-muted">(maks 2 MB)</span></label>
                            <input type="file" id="photo" name="photo" accept="image/*" class="form-control @error('photo') is-invalid @enderror">
                            @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label">Deskripsi <span class="text-muted">(opsional)</span></label>
                            <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $menu->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch form-switch-lg">
                                <input type="hidden" name="is_available" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_available" name="is_available" value="1" @checked(old('is_available', $menu->is_available))>
                                <label class="form-check-label" for="is_available">Tersedia untuk dipesan</label>
                            </div>
                        </div>
                    </div>
                    <button class="btn btn-primary mt-4">{{ $menu->exists ? 'Simpan perubahan' : 'Tambah menu' }}</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

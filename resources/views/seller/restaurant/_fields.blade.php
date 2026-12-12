<div class="row g-3">
    <div class="col-12">
        <label for="restaurant_name" class="form-label">Nama restoran</label>
        <input id="restaurant_name" name="restaurant_name" value="{{ old('restaurant_name', $restaurant?->name) }}" class="form-control @error('restaurant_name') is-invalid @enderror">
        @error('restaurant_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="address" class="form-label">Alamat</label>
        <input id="address" name="address" value="{{ old('address', $restaurant?->address) }}" class="form-control @error('address') is-invalid @enderror">
        @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label">Deskripsi <span class="text-muted">(opsional)</span></label>
        <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $restaurant?->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="open_time" class="form-label">Jam buka</label>
        <input type="time" id="open_time" name="open_time" value="{{ old('open_time', $restaurant ? substr($restaurant->open_time, 0, 5) : '08:00') }}" class="form-control @error('open_time') is-invalid @enderror">
        @error('open_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6 col-md-3">
        <label for="close_time" class="form-label">Jam tutup</label>
        <input type="time" id="close_time" name="close_time" value="{{ old('close_time', $restaurant ? substr($restaurant->close_time, 0, 5) : '21:00') }}" class="form-control @error('close_time') is-invalid @enderror">
        @error('close_time')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="logo" class="form-label">Logo <span class="text-muted">(JPG/PNG/WEBP, maks 2 MB)</span></label>
        <input type="file" id="logo" name="logo" accept="image/*" class="form-control @error('logo') is-invalid @enderror">
        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

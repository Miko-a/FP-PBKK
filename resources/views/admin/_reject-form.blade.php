<form method="POST" action="{{ route('admin.restaurants.reject', $restaurant) }}" class="collapse mt-2 {{ $errors->has('reason') && old('restaurant_id') == $restaurant->id ? 'show' : '' }}" id="reject-{{ $restaurant->id }}">
    @csrf @method('PATCH')
    <input type="hidden" name="restaurant_id" value="{{ $restaurant->id }}">
    <textarea name="reason" rows="2" class="form-control form-control-sm mb-2 @if($errors->has('reason') && old('restaurant_id') == $restaurant->id) is-invalid @endif" placeholder="Alasan penolakan (wajib)"></textarea>
    @if ($errors->has('reason') && old('restaurant_id') == $restaurant->id)<div class="invalid-feedback d-block mb-2">{{ $errors->first('reason') }}</div>@endif
    <button class="btn btn-sm btn-danger">Kirim penolakan</button>
</form>

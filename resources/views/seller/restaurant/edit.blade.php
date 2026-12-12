@extends('layouts.app')
@section('title', 'Profil restoran')

@section('content')
<x-page-header title="Profil restoran" :subtitle="'Status: '.$restaurant->status->label()">
    <x-slot:actions>@include('seller._open-toggle')</x-slot:actions>
</x-page-header>
@include('seller._status-banner')

<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('seller.restaurant.update') }}" enctype="multipart/form-data" novalidate>
            @csrf @method('PUT')
            <div class="d-flex align-items-center gap-3 mb-4">
                <x-thumb :src="$restaurant->logoUrl()" :name="$restaurant->name" size="xl" />
                <div class="small text-muted">Logo tampil di katalog dan halaman restoran.</div>
            </div>
            @include('seller.restaurant._fields')
            <button class="btn btn-primary mt-4">{{ $restaurant->status->value === 'rejected' ? 'Simpan & ajukan ulang' : 'Simpan perubahan' }}</button>
        </form>
    </div>
</div>
@endsection

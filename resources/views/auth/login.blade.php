@extends('layouts.app')
@section('title', 'Masuk')

@section('content')
<x-auth-shell>
                <h1 class="h2 mb-1">Masuk</h1>
                <p class="text-muted mb-4">Pembeli, penjual, dan admin masuk lewat halaman ini.</p>
                <form method="POST" action="{{ route('login') }}" novalidate>
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autofocus autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label" for="remember">Ingat saya</label>
                    </div>
                    <button class="btn btn-primary w-100">Masuk</button>
                </form>
                <hr>
                <p class="small text-center mb-1">Belum punya akun? <a href="{{ route('register') }}">Daftar sebagai pembeli</a></p>
                <p class="small text-center mb-0">Punya restoran? <a href="{{ route('register.seller') }}">Daftar sebagai penjual</a></p>
                            @if (app()->environment('local'))
                    @include('auth._demo-accounts')
                @endif
</x-auth-shell>
@endsection

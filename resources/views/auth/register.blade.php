@extends('layouts.app')
@section('title', 'Daftar pembeli')

@section('content')
<x-auth-shell>
                <h1 class="h2 mb-1">Daftar sebagai pembeli</h1>
                <p class="text-muted mb-4">Pesan dari banyak restoran dalam satu checkout.</p>
                <form method="POST" action="{{ route('register') }}" novalidate>
                    @csrf
                    @include('auth._account-fields')
                    <button class="btn btn-primary w-100 mt-4">Daftar</button>
                </form>
                <p class="small text-center mt-3 mb-0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
                <div class="panel p-3 mt-3 small d-flex gap-2">
                    <i class="bi bi-shop text-primary" aria-hidden="true"></i>
                    <div>Pendaftaran ini khusus <strong>pembeli</strong>. Punya restoran? <a href="{{ route('register.seller') }}">Daftar sebagai penjual</a>. Restoranmu akan tampil setelah disetujui admin.</div>
                </div>
            </x-auth-shell>
@endsection

@extends('layouts.app')
@section('title', 'Daftar penjual')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h2 mb-1">Daftarkan restoran Anda</h1>
                <p class="text-muted mb-3">Isi data akun dan profil restoran. Restoran baru tampil di katalog setelah <strong>disetujui super admin</strong>.</p>
                <ol class="small text-muted ps-3 mb-4">
                    <li>Daftar &amp; ajukan restoran (status <em>Menunggu Approval</em>).</li>
                    <li>Sambil menunggu, Anda sudah bisa login dan menyiapkan menu.</li>
                    <li>Setelah disetujui, Anda mendapat notifikasi dan bisa membuka toko.</li>
                </ol>
                <form method="POST" action="{{ route('register.seller') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    <h2 class="h6 fw-bold text-uppercase text-muted mb-3">1. Akun penjual</h2>
                    @include('auth._account-fields')
                    <h2 class="h6 fw-bold text-uppercase text-muted mt-4 mb-3">2. Profil restoran</h2>
                    @include('seller.restaurant._fields', ['restaurant' => null])
                    <button class="btn btn-primary w-100 mt-4">Daftar &amp; ajukan restoran</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

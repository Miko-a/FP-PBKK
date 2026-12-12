<?php

use App\Services\PaymentService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Batalkan transaksi yang lewat 15 menit tanpa dibayar (FR-16).
// Jalankan `php artisan schedule:work` saat demo, atau panggil manual perintah di bawah.
Artisan::command('transaksi:kedaluwarsa', function (PaymentService $payments) {
    $this->info($payments->expireOverdue().' transaksi dibatalkan karena kedaluwarsa.');
})->purpose('Batalkan transaksi yang belum dibayar lebih dari 15 menit');

Schedule::command('transaksi:kedaluwarsa')->everyMinute();

// Dipakai saat deploy (Docker entrypoint & job Wasmer Edge): migrate, lalu isi data demo
// hanya jika AUTO_SEED=true dan tabel users masih kosong, supaya data tidak terduplikasi.
Artisan::command('app:setup-database', function () {
    $this->call('migrate', ['--force' => true]);

    if (! filter_var(env('AUTO_SEED', false), FILTER_VALIDATE_BOOLEAN)) {
        $this->info('AUTO_SEED tidak aktif, seeder dilewati.');

        return;
    }

    if (DB::table('users')->exists()) {
        $this->info('Data sudah ada, seeder dilewati.');

        return;
    }

    $this->call('db:seed', ['--force' => true]);
})->purpose('Migrate database dan isi data demo sekali saja (AUTO_SEED=true)');

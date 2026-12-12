<?php

use App\Services\PaymentService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Batalkan transaksi yang lewat 15 menit tanpa dibayar (FR-16).
// Jalankan `php artisan schedule:work` saat demo, atau panggil manual perintah di bawah.
Artisan::command('transaksi:kedaluwarsa', function (PaymentService $payments) {
    $this->info($payments->expireOverdue().' transaksi dibatalkan karena kedaluwarsa.');
})->purpose('Batalkan transaksi yang belum dibayar lebih dari 15 menit');

Schedule::command('transaksi:kedaluwarsa')->everyMinute();

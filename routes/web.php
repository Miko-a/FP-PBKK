<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\Seller;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// ---------- Publik (tamu & pembeli) ----------
Route::get('/', HomeController::class)->name('home');
Route::get('/restoran/{restaurant}', [RestaurantController::class, 'show'])->name('restaurants.show');

// Webhook Midtrans (tanpa CSRF, diverifikasi dengan signature_key)
Route::post('/midtrans/notification', MidtransWebhookController::class)->name('midtrans.notification');

// ---------- Autentikasi ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/daftar', [RegisterController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store']);
    Route::get('/daftar/penjual', [RegisterController::class, 'createSeller'])->name('register.seller');
    Route::post('/daftar/penjual', [RegisterController::class, 'storeSeller']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Notifikasi (semua peran)
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifikasi/poll', [NotificationController::class, 'poll'])->name('notifications.poll');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'read'])->name('notifications.read');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');

    // ---------- Pembeli ----------
    Route::middleware('role:pembeli')->group(function () {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
        Route::post('/keranjang', [CartController::class, 'store'])->name('cart.store');
        Route::patch('/keranjang/{item}', [CartController::class, 'update'])->name('cart.update');
        Route::delete('/keranjang/{item}', [CartController::class, 'destroy'])->name('cart.destroy');

        Route::get('/checkout', [CheckoutController::class, 'create'])->name('checkout.create');
        Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

        Route::get('/pembayaran/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
        Route::post('/pembayaran/{transaction}/cek-status', [TransactionController::class, 'checkStatus'])->name('transactions.check');

        Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/pesanan/{order}/status', [OrderController::class, 'status'])->name('orders.status');
        Route::post('/pesanan/{order}/ulasan', [ReviewController::class, 'store'])->name('reviews.store');
    });

    // ---------- Penjual ----------
    Route::middleware('role:penjual')->prefix('penjual')->name('seller.')->group(function () {
        Route::get('/', Seller\DashboardController::class)->name('dashboard');

        Route::get('/restoran', [Seller\RestaurantController::class, 'edit'])->name('restaurant.edit');
        Route::put('/restoran', [Seller\RestaurantController::class, 'update'])->name('restaurant.update');
        Route::patch('/restoran/buka-tutup', [Seller\RestaurantController::class, 'toggleOpen'])->name('restaurant.toggle');

        Route::resource('menu', Seller\MenuController::class)->except('show')->parameters(['menu' => 'menu'])->names('menus');
        Route::patch('/menu/{menu}/ketersediaan', [Seller\MenuController::class, 'toggle'])->name('menus.toggle');

        Route::get('/pesanan', [Seller\OrderController::class, 'index'])->name('orders.index');
        Route::patch('/pesanan/{order}/terima', [Seller\OrderController::class, 'accept'])->name('orders.accept');
        Route::patch('/pesanan/{order}/tolak', [Seller\OrderController::class, 'reject'])->name('orders.reject');
        Route::patch('/pesanan/{order}/lanjut', [Seller\OrderController::class, 'advance'])->name('orders.advance');

        Route::get('/laporan', Seller\ReportController::class)->name('reports.index');
    });

    // ---------- Super admin ----------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        Route::get('/restoran', [Admin\RestaurantController::class, 'index'])->name('restaurants.index');
        Route::patch('/restoran/{restaurant}/setujui', [Admin\RestaurantController::class, 'approve'])->name('restaurants.approve');
        Route::patch('/restoran/{restaurant}/tolak', [Admin\RestaurantController::class, 'reject'])->name('restaurants.reject');
        Route::patch('/restoran/{restaurant}/aktif', [Admin\RestaurantController::class, 'toggleActive'])->name('restaurants.toggle');

        Route::get('/pengguna', [Admin\UserController::class, 'index'])->name('users.index');
        Route::patch('/pengguna/{user}/aktif', [Admin\UserController::class, 'toggleActive'])->name('users.toggle');

        Route::resource('kategori', Admin\CategoryController::class)->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['kategori' => 'category'])->names('categories');

        Route::get('/transaksi', [Admin\TransactionController::class, 'index'])->name('transactions.index');
        Route::get('/laporan', Admin\ReportController::class)->name('reports.index');
    });
});

<?php

namespace Tests;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => 'SB-Mid-server-TEST',
            'services.midtrans.client_key' => 'SB-Mid-client-TEST',
        ]);
    }

    protected function buyer(array $attributes = []): User
    {
        return User::factory()->create($attributes);
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /** Restoran disetujui & buka, dengan $menus menu seharga 10.000, 20.000, dst. */
    protected function restaurantWithMenus(int $menus = 2, array $attributes = []): Restaurant
    {
        $restaurant = Restaurant::factory()->create($attributes);
        $category = Category::firstOrCreate(['name' => 'Makanan']);

        for ($i = 1; $i <= $menus; $i++) {
            Menu::factory()->create([
                'restaurant_id' => $restaurant->id,
                'category_id' => $category->id,
                'name' => "Menu {$i} {$restaurant->name}",
                'price' => $i * 10000,
            ]);
        }

        return $restaurant->fresh();
    }

    /** Transaksi berisi satu pesanan dengan status tertentu, untuk menguji alur setelah pembayaran. */
    protected function orderFor(User $buyer, Restaurant $restaurant, OrderStatus $status, PaymentStatus $payment = PaymentStatus::Paid): Order
    {
        $menu = $restaurant->menus()->first();

        $transaction = Transaction::create([
            'user_id' => $buyer->id,
            'code' => 'TRX-TEST-'.Str::upper(Str::random(6)),
            'total_amount' => $menu->price,
            'payment_status' => $payment,
            'paid_at' => $payment === PaymentStatus::Paid ? now() : null,
            'expired_at' => now()->addMinutes(15),
        ]);

        $order = $transaction->orders()->create([
            'restaurant_id' => $restaurant->id,
            'order_type' => OrderType::Takeaway,
            'subtotal' => $menu->price,
            'status' => $status,
        ]);

        $order->items()->create([
            'menu_id' => $menu->id,
            'menu_name' => $menu->name,
            'price' => $menu->price,
            'quantity' => 1,
        ]);

        return $order;
    }

    /** Payload notifikasi Midtrans dengan signature yang valid. */
    protected function midtransPayload(Transaction $transaction, string $status, array $extra = []): array
    {
        $gross = $transaction->total_amount.'.00';
        $statusCode = $status === 'settlement' ? '200' : ($status === 'pending' ? '201' : '202');

        return array_merge([
            'order_id' => $transaction->code,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'transaction_status' => $status,
            'payment_type' => 'qris',
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $transaction->code.$statusCode.$gross.'SB-Mid-server-TEST'),
        ], $extra);
    }
}

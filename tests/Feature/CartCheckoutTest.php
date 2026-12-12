<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\CartItem;
use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CartCheckoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['*/snap/v1/transactions' => Http::response(['token' => 'snap-token-123'], 201)]);
    }

    public function test_tambah_menu_yang_sama_menambah_jumlah(): void
    {
        $buyer = $this->buyer();
        $menu = $this->restaurantWithMenus(1)->menus->first();

        $this->actingAs($buyer)->post('/keranjang', ['menu_id' => $menu->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/keranjang', ['menu_id' => $menu->id, 'quantity' => 2, 'note' => 'tidak pedas']);

        $item = CartItem::sole();
        $this->assertSame(3, $item->quantity);
        $this->assertSame('tidak pedas', $item->note);
    }

    public function test_menu_dari_restoran_tutup_tidak_bisa_ditambahkan(): void
    {
        $menu = $this->restaurantWithMenus(1, ['is_open' => false])->menus->first();

        $this->actingAs($this->buyer())->post('/keranjang', ['menu_id' => $menu->id, 'quantity' => 1])->assertSessionHas('error');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_item_restoran_yang_kemudian_tutup_tidak_bisa_checkout(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        CartItem::create(['user_id' => $buyer->id, 'menu_id' => $restaurant->menus->first()->id, 'quantity' => 1]);
        $restaurant->update(['is_open' => false]);

        $this->actingAs($buyer)->get('/keranjang')->assertSee('Restoran sedang tutup');
        $this->actingAs($buyer)->post('/checkout', ['orders' => [$restaurant->id => ['order_type' => 'takeaway']]])
            ->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_tc07_dine_in_tanpa_nomor_meja_ditolak(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        CartItem::create(['user_id' => $buyer->id, 'menu_id' => $restaurant->menus->first()->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post('/checkout', ['orders' => [$restaurant->id => ['order_type' => 'dine_in', 'table_number' => '']]])
            ->assertSessionHasErrors(["orders.{$restaurant->id}.table_number" => 'Nomor meja wajib diisi.']);
    }

    public function test_tc08_checkout_dua_restoran_membuat_satu_transaksi_dua_pesanan(): void
    {
        $buyer = $this->buyer();
        $nasi = $this->restaurantWithMenus(1);
        $minum = $this->restaurantWithMenus(2);
        CartItem::create(['user_id' => $buyer->id, 'menu_id' => $nasi->menus[0]->id, 'quantity' => 2, 'note' => 'pedas']);
        CartItem::create(['user_id' => $buyer->id, 'menu_id' => $minum->menus[1]->id, 'quantity' => 1]);

        $response = $this->actingAs($buyer)->post('/checkout', ['orders' => [
            $nasi->id => ['order_type' => 'dine_in', 'table_number' => '7'],
            $minum->id => ['order_type' => 'takeaway'],
        ]]);

        $transaction = Transaction::sole();
        $response->assertRedirect(route('transactions.show', $transaction));
        $this->assertSame(2 * 10000 + 20000, $transaction->total_amount);
        $this->assertSame(PaymentStatus::Pending, $transaction->payment_status);
        $this->assertCount(2, $transaction->orders);
        $this->assertTrue($transaction->orders->every(fn ($o) => $o->status === OrderStatus::MenungguPembayaran));
        $this->assertSame('7', $transaction->orders->firstWhere('restaurant_id', $nasi->id)->table_number);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertDatabaseHas('order_items', ['note' => 'pedas', 'quantity' => 2]);
    }

    public function test_harga_pesanan_tidak_berubah_saat_harga_menu_naik(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        $menu = $restaurant->menus->first();
        CartItem::create(['user_id' => $buyer->id, 'menu_id' => $menu->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post('/checkout', ['orders' => [$restaurant->id => ['order_type' => 'takeaway']]]);
        $menu->update(['price' => 99000, 'name' => 'Nama Baru']);

        $this->assertDatabaseHas('order_items', ['menu_name' => 'Menu 1 '.$restaurant->name, 'price' => 10000]);
    }

    public function test_halaman_pembayaran_meminta_snap_token(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        CartItem::create(['user_id' => $buyer->id, 'menu_id' => $restaurant->menus->first()->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post('/checkout', ['orders' => [$restaurant->id => ['order_type' => 'takeaway']]]);
        $transaction = Transaction::sole();

        $this->actingAs($buyer)->get(route('transactions.show', $transaction))->assertOk()->assertSee('snap-token-123');

        $this->assertSame('snap-token-123', $transaction->fresh()->snap_token);
        Http::assertSent(fn ($request) => $request['transaction_details']['order_id'] === $transaction->code
            && $request['transaction_details']['gross_amount'] === 10000);
    }

    public function test_pembeli_lain_tidak_bisa_melihat_transaksi(): void
    {
        $order = $this->orderFor($this->buyer(), $this->restaurantWithMenus(1), OrderStatus::MenungguKonfirmasi);

        $this->actingAs($this->buyer())->get(route('transactions.show', $order->transaction))->assertForbidden();
        $this->actingAs($this->buyer())->get(route('orders.show', $order))->assertForbidden();
    }
}

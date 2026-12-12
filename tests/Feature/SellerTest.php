<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Menu;
use App\Models\Restaurant;
use App\Notifications\OrderStatusUpdated;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerTest extends TestCase
{
    public function test_tc04_penjual_tidak_bisa_mengubah_menu_restoran_lain(): void
    {
        $mine = $this->restaurantWithMenus(1);
        $other = $this->restaurantWithMenus(1);
        $foreignMenu = $other->menus->first();

        $this->actingAs($mine->owner)->get(route('seller.menus.edit', $foreignMenu))->assertForbidden();
        $this->actingAs($mine->owner)->put(route('seller.menus.update', $foreignMenu), [
            'name' => 'Diretas', 'category_id' => $foreignMenu->category_id, 'price' => 1000,
        ])->assertForbidden();
        $this->actingAs($mine->owner)->delete(route('seller.menus.destroy', $foreignMenu))->assertForbidden();

        $this->assertNotSame('Diretas', $foreignMenu->fresh()->name);
    }

    public function test_tc06_harga_negatif_ditolak(): void
    {
        $restaurant = $this->restaurantWithMenus(1);

        $this->actingAs($restaurant->owner)->post(route('seller.menus.store'), [
            'name' => 'Es Teh', 'category_id' => $restaurant->menus->first()->category_id, 'price' => -1000,
        ])->assertSessionHasErrors(['price' => 'Harga harus lebih dari 0.']);
    }

    public function test_crud_menu_dengan_foto(): void
    {
        Storage::fake('public');
        $restaurant = $this->restaurantWithMenus(1);
        $categoryId = $restaurant->menus->first()->category_id;

        $this->actingAs($restaurant->owner)->post(route('seller.menus.store'), [
            'name' => 'Es Teh', 'category_id' => $categoryId, 'price' => 5000, 'is_available' => '1',
            'photo' => UploadedFile::fake()->create('teh.jpg', 100, 'image/jpeg'),
        ])->assertRedirect(route('seller.menus.index'));

        $menu = Menu::where('name', 'Es Teh')->sole();
        Storage::disk('public')->assertExists($menu->photo);

        $this->actingAs($restaurant->owner)->patch(route('seller.menus.toggle', $menu));
        $this->assertFalse($menu->fresh()->is_available);

        $this->actingAs($restaurant->owner)->delete(route('seller.menus.destroy', $menu));
        $this->assertModelMissing($menu);
    }

    public function test_alur_status_pesanan_dan_notifikasi_ke_pembeli(): void
    {
        Notification::fake();
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        $order = $this->orderFor($buyer, $restaurant, OrderStatus::MenungguKonfirmasi);
        $seller = $restaurant->owner;

        $this->actingAs($seller)->patch(route('seller.orders.accept', $order))->assertSessionHas('success');
        $this->assertSame(OrderStatus::Diproses, $order->fresh()->status);

        $this->actingAs($seller)->patch(route('seller.orders.advance', $order));
        $this->assertSame(OrderStatus::Siap, $order->fresh()->status);

        $this->actingAs($seller)->patch(route('seller.orders.advance', $order));
        $this->assertSame(OrderStatus::Selesai, $order->fresh()->status);

        Notification::assertSentToTimes($buyer, OrderStatusUpdated::class, 3);
    }

    public function test_tc12_pembeli_menerima_notifikasi_lewat_polling(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        $order = $this->orderFor($buyer, $restaurant, OrderStatus::Diproses);

        $this->actingAs($restaurant->owner)->patch(route('seller.orders.advance', $order));

        $this->actingAs($buyer)->getJson('/notifikasi/poll')
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.title', $order->number().': Siap');
    }

    public function test_penjual_menolak_pesanan_dengan_alasan_tercatat_refund_simulasi(): void
    {
        $restaurant = $this->restaurantWithMenus(1);
        $order = $this->orderFor($this->buyer(), $restaurant, OrderStatus::MenungguKonfirmasi);

        $this->actingAs($restaurant->owner)->patch(route('seller.orders.reject', $order), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($restaurant->owner)->patch(route('seller.orders.reject', $order), ['reason' => 'Bahan habis']);

        $order->refresh();
        $this->assertSame(OrderStatus::Dibatalkan, $order->status);
        $this->assertStringContainsString('refund simulasi', $order->cancel_reason);
    }

    public function test_penjual_tidak_bisa_menerima_pesanan_yang_belum_dibayar(): void
    {
        $restaurant = $this->restaurantWithMenus(1);
        $order = $this->orderFor($this->buyer(), $restaurant, OrderStatus::MenungguPembayaran);

        $this->actingAs($restaurant->owner)->patch(route('seller.orders.accept', $order))->assertSessionHas('error');
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
    }

    public function test_penjual_tidak_bisa_memproses_pesanan_restoran_lain(): void
    {
        $order = $this->orderFor($this->buyer(), $this->restaurantWithMenus(1), OrderStatus::MenungguKonfirmasi);
        $otherSeller = $this->restaurantWithMenus(1)->owner;

        $this->actingAs($otherSeller)->patch(route('seller.orders.accept', $order))->assertForbidden();
    }

    public function test_toko_baru_bisa_dibuka_setelah_disetujui(): void
    {
        $restaurant = Restaurant::factory()->pending()->create();

        $this->actingAs($restaurant->owner)->patch(route('seller.restaurant.toggle'))->assertSessionHas('error');
        $this->assertFalse($restaurant->fresh()->is_open);
    }

    public function test_restoran_ditolak_diajukan_ulang_setelah_diperbaiki(): void
    {
        $restaurant = Restaurant::factory()->create(['status' => 'rejected', 'rejection_reason' => 'Alamat kurang']);

        $this->actingAs($restaurant->owner)->put(route('seller.restaurant.update'), [
            'restaurant_name' => $restaurant->name, 'address' => 'Jl. Lengkap No. 1, Surabaya',
            'open_time' => '08:00', 'close_time' => '20:00',
        ])->assertSessionHas('success');

        $this->assertSame('pending', $restaurant->fresh()->status->value);
        $this->assertNull($restaurant->fresh()->rejection_reason);
    }
}

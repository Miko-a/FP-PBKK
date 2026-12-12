<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    public function test_tc13_rating_kedua_untuk_pesanan_yang_sama_ditolak(): void
    {
        $buyer = $this->buyer();
        $order = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::Selesai);

        $this->actingAs($buyer)->post(route('reviews.store', $order), ['rating' => 5, 'comment' => 'Mantap'])->assertSessionHas('success');
        $this->actingAs($buyer)->post(route('reviews.store', $order), ['rating' => 1])->assertSessionHas('error');

        $this->assertDatabaseCount('reviews', 1);
        $this->assertDatabaseHas('reviews', ['order_id' => $order->id, 'rating' => 5]);
    }

    public function test_pesanan_yang_belum_selesai_tidak_bisa_dirating(): void
    {
        $buyer = $this->buyer();
        $order = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::Diproses);

        $this->actingAs($buyer)->post(route('reviews.store', $order), ['rating' => 4])->assertSessionHas('error');
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_rating_harus_1_sampai_5(): void
    {
        $buyer = $this->buyer();
        $order = $this->orderFor($buyer, $this->restaurantWithMenus(1), OrderStatus::Selesai);

        $this->actingAs($buyer)->post(route('reviews.store', $order), ['rating' => 6])->assertSessionHasErrors('rating');
    }

    public function test_rata_rata_rating_tampil_di_halaman_restoran(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        foreach ([4, 5] as $rating) {
            $order = $this->orderFor($buyer, $restaurant, OrderStatus::Selesai);
            $this->actingAs($buyer)->post(route('reviews.store', $order), ['rating' => $rating]);
        }

        $this->get(route('restaurants.show', $restaurant))->assertSee('4,5');
    }
}

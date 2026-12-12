<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Models\Category;
use App\Models\Restaurant;
use App\Notifications\RestaurantReviewed;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminTest extends TestCase
{
    public function test_tc14_menolak_restoran_tanpa_alasan_ditolak(): void
    {
        $restaurant = Restaurant::factory()->pending()->create();

        $this->actingAs($this->admin())->patch(route('admin.restaurants.reject', $restaurant), ['reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Alasan wajib diisi.']);

        $this->assertSame(RestaurantStatus::Pending, $restaurant->fresh()->status);
    }

    public function test_approval_memberi_tahu_penjual_dan_restoran_tampil(): void
    {
        Notification::fake();
        $restaurant = Restaurant::factory()->pending()->create(['name' => 'Warung Baru']);

        $this->actingAs($this->admin())->patch(route('admin.restaurants.approve', $restaurant));

        $this->assertSame(RestaurantStatus::Approved, $restaurant->fresh()->status);
        Notification::assertSentTo($restaurant->owner, RestaurantReviewed::class);
        $this->get('/')->assertSee('Warung Baru');
    }

    public function test_penolakan_menyimpan_alasan(): void
    {
        $restaurant = Restaurant::factory()->pending()->create();

        $this->actingAs($this->admin())->patch(route('admin.restaurants.reject', $restaurant), ['reason' => 'Alamat tidak jelas']);

        $this->assertSame(RestaurantStatus::Rejected, $restaurant->fresh()->status);
        $this->assertSame('Alamat tidak jelas', $restaurant->fresh()->rejection_reason);
    }

    public function test_pengguna_yang_dinonaktifkan_langsung_keluar(): void
    {
        $buyer = $this->buyer();

        $this->actingAs($this->admin())->patch(route('admin.users.toggle', $buyer));
        $this->assertFalse($buyer->fresh()->is_active);

        $this->actingAs($buyer->fresh())->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_crud_kategori_dan_kategori_terpakai_tidak_bisa_dihapus(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Gorengan'])->assertSessionHas('success');
        $category = Category::where('name', 'Gorengan')->sole();

        $this->actingAs($admin)->put(route('admin.categories.update', $category), ['name' => 'Aneka Gorengan']);
        $this->assertSame('Aneka Gorengan', $category->fresh()->name);

        $used = $this->restaurantWithMenus(1)->menus->first()->category;
        $this->actingAs($admin)->delete(route('admin.categories.destroy', $used))->assertSessionHas('error');
        $this->assertModelExists($used);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category));
        $this->assertModelMissing($category);
    }

    public function test_semua_halaman_admin_bisa_dibuka(): void
    {
        $admin = $this->admin();
        $this->restaurantWithMenus(1);

        foreach (['admin.dashboard', 'admin.restaurants.index', 'admin.users.index', 'admin.categories.index', 'admin.transactions.index', 'admin.reports.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
    }
}

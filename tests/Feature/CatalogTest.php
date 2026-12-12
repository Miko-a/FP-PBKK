<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    public function test_katalog_hanya_menampilkan_restoran_disetujui_dan_aktif(): void
    {
        $this->restaurantWithMenus(1, ['name' => 'Warung Tampil']);
        Restaurant::factory()->pending()->create(['name' => 'Warung Pending']);
        Restaurant::factory()->create(['name' => 'Warung Nonaktif', 'is_active' => false]);

        $this->get('/')->assertOk()->assertSee('Warung Tampil')->assertDontSee('Warung Pending')->assertDontSee('Warung Nonaktif');
    }

    public function test_restoran_pending_tidak_bisa_dibuka(): void
    {
        $restaurant = Restaurant::factory()->pending()->create();

        $this->get(route('restaurants.show', $restaurant))->assertNotFound();
    }

    public function test_pencarian_menu_dan_filter_kategori(): void
    {
        $restaurant = $this->restaurantWithMenus(1);
        $restaurant->menus()->first()->update(['name' => 'Soto Lamongan Spesial']);

        $this->get('/?q=Soto')->assertOk()->assertSee('Soto Lamongan Spesial');
        $this->get('/?q=Pizza')->assertOk()->assertDontSee('Soto Lamongan Spesial');
    }

    public function test_tc05_tamu_diarahkan_ke_login_lalu_kembali_ke_menu(): void
    {
        $restaurant = $this->restaurantWithMenus(1);
        $buyer = $this->buyer();
        $back = route('restaurants.show', $restaurant).'#menu-'.$restaurant->menus->first()->id;
        $loginUrl = route('login', ['redirect' => $back]);

        $this->get(route('restaurants.show', $restaurant))->assertSee(e($loginUrl), false);

        $this->get($loginUrl)->assertOk();
        $this->post('/login', ['email' => $buyer->email, 'password' => 'password'])->assertRedirect($back);
    }

    public function test_redirect_ke_situs_luar_diabaikan(): void
    {
        $buyer = $this->buyer();

        $this->get('/login?redirect=https://evil.example.com/');
        $this->post('/login', ['email' => $buyer->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
    }
}

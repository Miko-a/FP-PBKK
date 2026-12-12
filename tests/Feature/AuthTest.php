<?php

namespace Tests\Feature;

use App\Enums\RestaurantStatus;
use App\Models\User;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_tc01_registrasi_dengan_email_terdaftar_ditolak(): void
    {
        $this->buyer(['email' => 'rina@example.com']);

        $this->from('/daftar')->post('/daftar', [
            'name' => 'Rina Lain', 'email' => 'rina@example.com', 'phone' => '081234567890',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect('/daftar')->assertSessionHasErrors(['email' => 'Email sudah digunakan.']);

        $this->assertGuest();
    }

    public function test_registrasi_pembeli_berhasil(): void
    {
        $this->post('/daftar', [
            'name' => 'Rina', 'email' => 'rina@example.com', 'phone' => '081234567890',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect();

        $this->assertAuthenticated();
        $this->assertTrue(User::where('email', 'rina@example.com')->first()->isPembeli());
    }

    public function test_form_daftar_pembeli_tidak_bisa_menyusupkan_peran_lain(): void
    {
        $this->post('/daftar', [
            'name' => 'Penyusup', 'email' => 'nakal@example.com', 'phone' => '081234567890',
            'password' => 'password123', 'password_confirmation' => 'password123', 'role' => 'admin',
        ]);

        $this->assertTrue(User::where('email', 'nakal@example.com')->sole()->isPembeli());
    }

    public function test_penjual_baru_tidak_tampil_dan_tidak_bisa_buka_toko_sebelum_disetujui(): void
    {
        $this->post('/daftar/penjual', [
            'name' => 'Bu Ani', 'email' => 'ani@example.com', 'phone' => '081234567890',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'restaurant_name' => 'Dapur Ani', 'address' => 'Jl. Kampus 2', 'open_time' => '08:00', 'close_time' => '20:00',
        ]);
        $seller = User::where('email', 'ani@example.com')->sole();

        $this->actingAs($seller)->patch(route('seller.restaurant.toggle'))->assertSessionHas('error');
        $this->get(route('restaurants.show', $seller->restaurant))->assertNotFound();

        $this->actingAs($this->admin())->patch(route('admin.restaurants.approve', $seller->restaurant));
        $this->actingAs($seller->fresh())->patch(route('seller.restaurant.toggle'))->assertSessionHas('success');
        $this->get(route('restaurants.show', $seller->restaurant))->assertOk();
    }

    public function test_kotak_akun_demo_tidak_tampil_di_luar_lokal(): void
    {
        $this->get('/login')->assertOk()->assertDontSee('Akun demo');
    }

    public function test_tc02_login_dengan_password_salah_ditolak(): void
    {
        $user = $this->buyer();

        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'salah-banget'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_tc03_pembeli_tidak_bisa_membuka_dashboard_admin(): void
    {
        $this->actingAs($this->buyer())->get('/admin')->assertForbidden();
    }

    public function test_penjual_tidak_bisa_membuka_keranjang(): void
    {
        $seller = $this->restaurantWithMenus(1)->owner;

        $this->actingAs($seller)->get('/keranjang')->assertForbidden();
    }

    public function test_registrasi_penjual_membuat_restoran_menunggu_approval(): void
    {
        $this->post('/daftar/penjual', [
            'name' => 'Pak Budi', 'email' => 'budi@example.com', 'phone' => '081234567890',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'restaurant_name' => 'Warung Budi', 'address' => 'Jl. Kampus 1', 'open_time' => '08:00', 'close_time' => '20:00',
        ])->assertRedirect(route('seller.dashboard'));

        $user = User::where('email', 'budi@example.com')->first();
        $this->assertTrue($user->isPenjual());
        $this->assertSame(RestaurantStatus::Pending, $user->restaurant->status);
        $this->get('/')->assertDontSee('Warung Budi');
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_mengarahkan_sesuai_peran(): void
    {
        $admin = $this->admin();

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(route('admin.dashboard'));
    }
}

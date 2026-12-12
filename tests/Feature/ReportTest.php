<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Services\ReportService;
use Tests\TestCase;

class ReportTest extends TestCase
{
    public function test_tc15_laporan_bulanan_hanya_menghitung_pesanan_selesai(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(2);

        $this->orderFor($buyer, $restaurant, OrderStatus::Selesai);   // 10.000
        $this->orderFor($buyer, $restaurant, OrderStatus::Selesai);   // 10.000
        $this->orderFor($buyer, $restaurant, OrderStatus::Diproses);  // belum dihitung
        $this->orderFor($buyer, $restaurant, OrderStatus::Dibatalkan);

        $report = app(ReportService::class)->seller($restaurant, 'bulanan');

        $this->assertSame(20000, $report['revenue']);
        $this->assertSame(2, $report['orders']);
        $this->assertSame(1, $report['cancelled']);
        $this->assertSame(2, (int) $report['topMenus']->first()->qty);
        $this->assertSame(20000, array_sum($report['daily']));
    }

    public function test_halaman_laporan_dan_dashboard_penjual_bisa_dibuka(): void
    {
        $restaurant = $this->restaurantWithMenus(1);
        $this->orderFor($this->buyer(), $restaurant, OrderStatus::Selesai);

        foreach (['harian', 'mingguan', 'bulanan'] as $period) {
            $this->actingAs($restaurant->owner)->get(route('seller.reports.index', ['period' => $period]))->assertOk();
        }
        $this->actingAs($restaurant->owner)->get(route('seller.dashboard'))->assertOk();
        $this->actingAs($restaurant->owner)->get(route('seller.orders.index'))->assertOk();
    }

    public function test_laporan_platform(): void
    {
        $buyer = $this->buyer();
        $restaurant = $this->restaurantWithMenus(1);
        $this->orderFor($buyer, $restaurant, OrderStatus::Selesai);

        $report = app(ReportService::class)->platform('harian');

        $this->assertSame(10000, $report['transactionTotal']);
        $this->assertSame(1, $report['transactionCount']);
        $this->assertSame($restaurant->name, $report['topRestaurants']->first()->name);
    }
}

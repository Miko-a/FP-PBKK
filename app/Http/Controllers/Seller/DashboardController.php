<?php

namespace App\Http\Controllers\Seller;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

/** Dashboard penjual: pesanan hari ini, pendapatan hari ini, menu habis (FR-41). */
class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        $restaurant = $request->user()->restaurant;

        $todayOrders = $restaurant->orders()
            ->whereDate('created_at', today())
            ->whereNot('status', OrderStatus::MenungguPembayaran)
            ->count();

        $waiting = $restaurant->orders()->where('status', OrderStatus::MenungguKonfirmasi)->count();
        $soldOut = $restaurant->menus()->where('is_available', false)->orderBy('name')->get();
        $week = $reports->seller($restaurant, 'mingguan');
        $today = $reports->seller($restaurant, 'harian');

        return view('seller.dashboard', compact('restaurant', 'todayOrders', 'waiting', 'soldOut', 'week', 'today'));
    }
}

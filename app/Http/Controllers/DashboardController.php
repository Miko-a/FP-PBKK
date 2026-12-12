<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;

/** Dashboard pembeli: pesanan aktif (FR-41). */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        $activeOrders = Order::with('restaurant', 'items', 'transaction')
            ->whereHas('transaction', fn ($t) => $t->where('user_id', $user->id))
            ->whereNotIn('status', [OrderStatus::Selesai, OrderStatus::Dibatalkan])
            ->latest()
            ->get();

        $toReview = Order::with('restaurant')
            ->whereHas('transaction', fn ($t) => $t->where('user_id', $user->id))
            ->where('status', OrderStatus::Selesai)
            ->doesntHave('review')
            ->latest()->limit(5)->get();

        return view('buyer.dashboard', compact('activeOrders', 'toReview'));
    }
}

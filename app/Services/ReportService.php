<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Restaurant;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Laporan penjual (FR-32) dan laporan platform (FR-33).
 * Pendapatan dihitung dari pesanan berstatus Selesai (TC-15).
 * Query memakai fungsi DATE() yang tersedia di SQLite maupun MySQL.
 */
class ReportService
{
    public const PERIODS = ['harian' => 'Hari ini', 'mingguan' => '7 hari terakhir', 'bulanan' => 'Bulan ini'];

    /** @return array{0: Carbon, 1: Carbon} */
    public function range(string $period): array
    {
        return match ($period) {
            'harian' => [now()->startOfDay(), now()->endOfDay()],
            'mingguan' => [now()->subDays(6)->startOfDay(), now()->endOfDay()],
            default => [now()->startOfMonth(), now()->endOfMonth()],
        };
    }

    public function seller(Restaurant $restaurant, string $period): array
    {
        [$from, $to] = $this->range($period);

        $done = Order::query()
            ->where('restaurant_id', $restaurant->id)
            ->where('status', OrderStatus::Selesai)
            ->whereBetween('created_at', [$from, $to]);

        $topMenus = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.restaurant_id', $restaurant->id)
            ->where('orders.status', OrderStatus::Selesai->value)
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('order_items.menu_name')
            ->select('order_items.menu_name')
            ->selectRaw('SUM(order_items.quantity) as qty, SUM(order_items.quantity * order_items.price) as revenue')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        return [
            'revenue' => (int) (clone $done)->sum('subtotal'),
            'orders' => (clone $done)->count(),
            'cancelled' => Order::where('restaurant_id', $restaurant->id)
                ->where('status', OrderStatus::Dibatalkan)
                ->whereBetween('created_at', [$from, $to])->count(),
            'topMenus' => $topMenus,
            'daily' => $this->dailySeries(
                (clone $done)->selectRaw('DATE(created_at) as day, SUM(subtotal) as total')->groupByRaw('DATE(created_at)')->pluck('total', 'day'),
                $from, $to,
            ),
        ];
    }

    public function platform(string $period): array
    {
        [$from, $to] = $this->range($period);

        $paid = Transaction::query()
            ->where('payment_status', PaymentStatus::Paid)
            ->whereBetween('paid_at', [$from, $to]);

        $topRestaurants = Restaurant::query()
            ->join('orders', 'orders.restaurant_id', '=', 'restaurants.id')
            ->where('orders.status', OrderStatus::Selesai->value)
            ->whereBetween('orders.created_at', [$from, $to])
            ->groupBy('restaurants.id', 'restaurants.name')
            ->select('restaurants.id', 'restaurants.name')
            ->selectRaw('COUNT(orders.id) as order_count, SUM(orders.subtotal) as revenue')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get();

        return [
            'transactionTotal' => (int) (clone $paid)->sum('total_amount'),
            'transactionCount' => (clone $paid)->count(),
            'orders' => Order::whereBetween('created_at', [$from, $to])
                ->whereNot('status', OrderStatus::MenungguPembayaran)->count(),
            'buyers' => User::where('role', Role::Pembeli)->count(),
            'sellers' => User::where('role', Role::Penjual)->count(),
            'topRestaurants' => $topRestaurants,
            'daily' => $this->dailySeries(
                (clone $paid)->selectRaw('DATE(paid_at) as day, SUM(total_amount) as total')->groupByRaw('DATE(paid_at)')->pluck('total', 'day'),
                $from, $to,
            ),
        ];
    }

    /** Isi setiap tanggal dalam rentang (hari tanpa penjualan bernilai 0) untuk grafik FR-34. */
    private function dailySeries(Collection $totals, Carbon $from, Carbon $to): array
    {
        $series = [];
        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $day) {
            $key = $day->format('Y-m-d');
            $series[$day->translatedFormat('d M')] = (int) ($totals[$key] ?? 0);
        }

        return $series;
    }
}

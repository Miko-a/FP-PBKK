<?php

namespace App\Http\Controllers\Seller;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidOrderTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReasonRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Pesanan masuk: terima, tolak, dan ubah status (FR-19, FR-20, FR-21). */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'aktif');

        $orders = $request->user()->restaurant->orders()
            ->with('items', 'transaction.user')
            // Pesanan yang belum dibayar tidak ditampilkan ke penjual (FR-19)
            ->whereNot('status', OrderStatus::MenungguPembayaran)
            ->when($tab === 'aktif', fn ($q) => $q->whereIn('status', [OrderStatus::MenungguKonfirmasi, OrderStatus::Diproses, OrderStatus::Siap]))
            ->when($tab === 'riwayat', fn ($q) => $q->whereIn('status', [OrderStatus::Selesai, OrderStatus::Dibatalkan]))
            ->orderByRaw("CASE status WHEN 'menunggu_konfirmasi' THEN 0 WHEN 'diproses' THEN 1 WHEN 'siap' THEN 2 ELSE 3 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('seller.orders.index', compact('orders', 'tab'));
    }

    public function accept(Order $order, OrderService $service)
    {
        return $this->run($order, fn () => $service->accept($order), 'Pesanan diterima dan sedang diproses.');
    }

    public function reject(ReasonRequest $request, Order $order, OrderService $service)
    {
        return $this->run($order, fn () => $service->reject($order, $request->validated('reason')), 'Pesanan ditolak (refund simulasi dicatat).');
    }

    public function advance(Order $order, OrderService $service)
    {
        return $this->run($order, fn () => $service->advance($order), 'Status pesanan diperbarui.');
    }

    private function run(Order $order, callable $action, string $message)
    {
        Gate::authorize('manage', $order);

        try {
            $action();
        } catch (InvalidOrderTransition $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', $message);
    }
}

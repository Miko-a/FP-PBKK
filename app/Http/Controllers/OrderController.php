<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Riwayat dan status pesanan pembeli (FR-22). */
class OrderController extends Controller
{
    public function index(Request $request)
    {
        $transactions = Transaction::with('orders.restaurant', 'orders.review')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return view('orders.index', compact('transactions'));
    }

    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        $order->load('restaurant', 'items', 'transaction', 'review');

        return view('orders.show', compact('order'));
    }

    /** Dipakai halaman detail untuk memperbarui badge status tanpa refresh (FR-25). */
    public function status(Order $order)
    {
        Gate::authorize('view', $order);

        return response()->json([
            'status' => $order->status->value,
            'label' => $order->status->label(),
            'color' => $order->status->color(),
        ]);
    }
}

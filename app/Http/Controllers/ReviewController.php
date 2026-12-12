<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReviewRequest;
use App\Models\Order;
use Illuminate\Support\Facades\Gate;

/** Rating 1–5 sekali per pesanan Selesai (FR-26, TC-13). */
class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Order $order)
    {
        Gate::authorize('review', $order);

        if (! $order->canBeReviewed()) {
            return back()->with('error', 'Pesanan ini sudah diberi rating atau belum selesai.');
        }

        $order->review()->create($request->validated() + [
            'user_id' => $request->user()->id,
            'restaurant_id' => $order->restaurant_id,
        ]);

        return back()->with('success', 'Terima kasih atas ulasan Anda!');
    }
}

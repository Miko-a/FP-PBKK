<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Services\CheckoutService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function create(Request $request, CheckoutService $checkout)
    {
        $groups = $checkout->cartGroups($request->user());

        if ($groups->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        if ($groups->contains(fn ($g) => $g->hasUnavailable)) {
            return redirect()->route('cart.index')->with('error', 'Hapus dulu menu yang habis atau dari restoran yang tutup.');
        }

        return view('checkout.create', ['groups' => $groups, 'total' => $groups->sum('subtotal')]);
    }

    public function store(CheckoutRequest $request, CheckoutService $checkout)
    {
        $transaction = $checkout->checkout($request->user(), $request->validated('orders'));

        return redirect()->route('transactions.show', $transaction);
    }
}

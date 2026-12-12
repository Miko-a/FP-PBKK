<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartItemRequest;
use App\Models\CartItem;
use App\Models\Menu;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Keranjang multi-restoran (FR-09, FR-10, FR-11). */
class CartController extends Controller
{
    public function index(Request $request, CheckoutService $checkout)
    {
        $groups = $checkout->cartGroups($request->user());

        return view('cart.index', [
            'groups' => $groups,
            'total' => $groups->sum('subtotal'),
            'canCheckout' => $groups->isNotEmpty() && ! $groups->contains(fn ($g) => $g->hasUnavailable),
        ]);
    }

    public function store(CartItemRequest $request)
    {
        $menu = Menu::with('restaurant.owner')->findOrFail($request->integer('menu_id'));

        if (! $menu->restaurant->canAcceptOrders() || ! $menu->is_available) {
            return back()->with('error', 'Menu ini sedang tidak bisa dipesan.');
        }

        $item = CartItem::firstOrNew(['user_id' => $request->user()->id, 'menu_id' => $menu->id]);
        $item->quantity = min(50, ($item->exists ? $item->quantity : 0) + $request->integer('quantity'));
        $item->note = $request->input('note') ?: $item->note;
        $item->save();

        return back()->with('success', "{$menu->name} ditambahkan ke keranjang.");
    }

    public function update(CartItemRequest $request, CartItem $item)
    {
        Gate::authorize('update', $item);

        $item->update($request->safe()->only('quantity', 'note'));

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function destroy(CartItem $item)
    {
        Gate::authorize('delete', $item);

        $item->delete();

        return back()->with('success', 'Item dihapus dari keranjang.');
    }
}

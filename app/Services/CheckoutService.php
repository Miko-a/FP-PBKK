<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Models\CartItem;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Satu checkout = satu transaksi pembayaran yang dipecah menjadi satu pesanan per restoran (FR-13).
 */
class CheckoutService
{
    /** Item keranjang pengguna, dikelompokkan per restoran (FR-09). */
    public function cartGroups(User $user): Collection
    {
        return $user->cartItems()
            ->with('menu.restaurant.owner', 'menu.category')
            ->oldest()
            ->get()
            ->groupBy(fn (CartItem $item) => $item->menu->restaurant_id)
            ->map(fn (Collection $items) => (object) [
                'restaurant' => $items->first()->menu->restaurant,
                'items' => $items,
                'subtotal' => $items->sum(fn (CartItem $i) => $i->lineTotal()),
                'hasUnavailable' => $items->contains(fn (CartItem $i) => $i->unavailableReason() !== null),
            ]);
    }

    /**
     * @param  array<int, array{order_type: string, table_number?: ?string}>  $choices  per restaurant_id
     */
    public function checkout(User $user, array $choices): Transaction
    {
        return DB::transaction(function () use ($user, $choices) {
            $groups = $this->cartGroups($user);

            if ($groups->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Keranjang Anda masih kosong.']);
            }

            if ($groups->contains(fn ($g) => $g->hasUnavailable)) {
                throw ValidationException::withMessages([
                    'cart' => 'Ada menu yang habis atau restoran yang sedang tutup. Hapus item tersebut dulu.',
                ]);
            }

            $transaction = Transaction::create([
                'user_id' => $user->id,
                'code' => 'TRX-'.now()->format('ymdHis').'-'.Str::upper(Str::random(4)),
                'total_amount' => $groups->sum('subtotal'),
                'payment_status' => PaymentStatus::Pending,
                'expired_at' => now()->addMinutes(config('services.midtrans.expiry_minutes')),
            ]);

            foreach ($groups as $restaurantId => $group) {
                $type = OrderType::from($choices[$restaurantId]['order_type']);

                $order = $transaction->orders()->create([
                    'restaurant_id' => $restaurantId,
                    'order_type' => $type,
                    'table_number' => $type === OrderType::DineIn ? $choices[$restaurantId]['table_number'] : null,
                    'subtotal' => $group->subtotal,
                    'status' => OrderStatus::MenungguPembayaran,
                ]);

                // Salin nama & harga menu saat ini (NFR-06)
                foreach ($group->items as $item) {
                    $order->items()->create([
                        'menu_id' => $item->menu_id,
                        'menu_name' => $item->menu->name,
                        'price' => $item->menu->price,
                        'quantity' => $item->quantity,
                        'note' => $item->note,
                    ]);
                }
            }

            $user->cartItems()->delete();

            return $transaction;
        });
    }
}

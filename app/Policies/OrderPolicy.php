<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    /** Pembeli pemilik pesanan. */
    public function view(User $user, Order $order): bool
    {
        return $order->transaction->user_id === $user->id;
    }

    /** Penjual pemilik restoran (NFR-04). */
    public function manage(User $user, Order $order): bool
    {
        return $user->isPenjual() && $user->restaurant?->id === $order->restaurant_id;
    }

    public function review(User $user, Order $order): bool
    {
        return $this->view($user, $order);
    }
}

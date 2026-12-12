<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Notifications\OrderStatusUpdated;

/**
 * Aksi penjual terhadap pesanan masuk (FR-20, FR-21). Setiap perubahan memberi tahu pembeli.
 */
class OrderService
{
    public function accept(Order $order): void
    {
        $this->move($order, OrderStatus::Diproses);
    }

    public function reject(Order $order, string $reason): void
    {
        $this->move($order, OrderStatus::Dibatalkan, "Ditolak penjual: {$reason} (refund simulasi)");
    }

    /** Maju satu langkah: Diproses -> Siap -> Selesai. */
    public function advance(Order $order): void
    {
        $next = $order->status->next();
        abort_if($next === null, 422, 'Pesanan ini tidak bisa dimajukan lagi.');

        $this->move($order, $next);
    }

    private function move(Order $order, OrderStatus $to, ?string $reason = null): void
    {
        $order->transitionTo($to, $reason);
        $order->load('transaction.user', 'restaurant');
        $order->transaction->user->notify(new OrderStatusUpdated($order));
    }
}

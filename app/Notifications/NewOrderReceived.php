<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Notifications\Notification;

/** Ke penjual: ada pesanan baru yang sudah dibayar. */
class NewOrderReceived extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $o = $this->order;
        $type = $o->order_type->label().($o->table_number ? ' meja '.$o->table_number : '');

        return [
            'title' => 'Pesanan baru masuk',
            'message' => "{$o->number()} ({$type}) senilai ".rupiah($o->subtotal).'. Segera konfirmasi.',
            'url' => route('seller.orders.index', absolute: false),
            'icon' => 'bag-check',
        ];
    }
}

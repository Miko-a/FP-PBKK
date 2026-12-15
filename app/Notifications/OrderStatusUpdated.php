<?php

namespace App\Notifications;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Notifications\Notification;

/** Ke pembeli: status pesanannya berubah. */
class OrderStatusUpdated extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $o = $this->order;
        $resto = $o->restaurant->name;

        $message = match ($o->status) {
            OrderStatus::MenungguKonfirmasi => "Pembayaran diterima. Pesanan di {$resto} menunggu konfirmasi penjual.",
            OrderStatus::Diproses => "Pesanan Anda di {$resto} sedang diproses.",
            OrderStatus::Siap => $o->order_type->value === 'dine_in'
                ? "Pesanan Anda di {$resto} siap diantar ke meja {$o->table_number}."
                : "Pesanan Anda di {$resto} siap diambil.",
            OrderStatus::Selesai => "Pesanan di {$resto} selesai. Yuk beri rating!",
            OrderStatus::Dibatalkan => "Pesanan di {$resto} dibatalkan. {$o->cancel_reason}",
            default => "Status pesanan di {$resto}: {$o->status->label()}.",
        };

        return [
            'title' => "{$o->number()}: {$o->status->label()}",
            'message' => $message,
            'url' => route('orders.show', $o, absolute: false),
            'icon' => $o->status === OrderStatus::Dibatalkan ? 'x-circle' : 'bell',
        ];
    }
}

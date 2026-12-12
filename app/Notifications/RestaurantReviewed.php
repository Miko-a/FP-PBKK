<?php

namespace App\Notifications;

use App\Enums\RestaurantStatus;
use App\Models\Restaurant;
use Illuminate\Notifications\Notification;

/** Ke penjual: hasil approval restoran (FR-23, alur A). */
class RestaurantReviewed extends Notification
{
    public function __construct(public Restaurant $restaurant) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $approved = $this->restaurant->status === RestaurantStatus::Approved;

        return [
            'title' => $approved ? 'Restoran disetujui' : 'Pendaftaran restoran ditolak',
            'message' => $approved
                ? "{$this->restaurant->name} sudah tampil di katalog. Jangan lupa buka toko!"
                : "Alasan: {$this->restaurant->rejection_reason}. Perbaiki data lalu ajukan ulang.",
            'url' => route('seller.restaurant.edit', absolute: false),
            'icon' => $approved ? 'patch-check' : 'exclamation-triangle',
        ];
    }
}

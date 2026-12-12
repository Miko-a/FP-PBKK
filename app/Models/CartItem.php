<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['user_id', 'menu_id', 'quantity', 'note'];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function lineTotal(): int
    {
        return $this->menu->price * $this->quantity;
    }

    /** Item tidak bisa di-checkout jika menu habis atau restorannya tutup (FR-11). */
    public function unavailableReason(): ?string
    {
        if (! $this->menu->restaurant->canAcceptOrders()) {
            return 'Restoran sedang tutup';
        }

        if (! $this->menu->is_available) {
            return 'Menu habis';
        }

        return null;
    }
}

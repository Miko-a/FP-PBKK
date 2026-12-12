<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Exceptions\InvalidOrderTransition;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'transaction_id', 'restaurant_id', 'order_type', 'table_number', 'subtotal', 'status', 'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'order_type' => OrderType::class,
            'status' => OrderStatus::class,
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function buyer(): User
    {
        return $this->transaction->user;
    }

    /** Nomor pesanan yang mudah dibaca, misalnya ORD-00012. */
    public function number(): string
    {
        return 'ORD-'.str_pad((string) $this->id, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Satu-satunya pintu untuk mengubah status pesanan, agar aturan siklus status
     * (OrderStatus::canTransitionTo) selalu dicek, baik oleh sistem maupun penjual.
     *
     * @throws InvalidOrderTransition
     */
    public function transitionTo(OrderStatus $to, ?string $cancelReason = null): void
    {
        if (! $this->status->canTransitionTo($to)) {
            throw new InvalidOrderTransition($this->status, $to);
        }

        $this->status = $to;
        if ($to === OrderStatus::Dibatalkan) {
            $this->cancel_reason = $cancelReason;
        }
        $this->save();
    }

    public function canBeReviewed(): bool
    {
        return $this->status === OrderStatus::Selesai && ! $this->review()->exists();
    }
}

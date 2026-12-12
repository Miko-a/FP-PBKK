<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Transaction extends Model
{
    protected $fillable = [
        'user_id', 'code', 'total_amount', 'payment_status', 'payment_method',
        'snap_token', 'paid_at', 'expired_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'integer',
            'payment_status' => PaymentStatus::class,
            'paid_at' => 'datetime',
            'expired_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('payment_status', PaymentStatus::Pending)
            ->where('expired_at', '<=', now());
    }

    public function isPending(): bool
    {
        return $this->payment_status === PaymentStatus::Pending;
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }
}

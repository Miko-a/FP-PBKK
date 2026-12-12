<?php

namespace App\Models;

use App\Enums\RestaurantStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Restaurant extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'address', 'description', 'logo', 'open_time', 'close_time',
        'is_open', 'is_active', 'status', 'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
            'is_active' => 'boolean',
            'status' => RestaurantStatus::class,
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /** Restoran yang boleh tampil di katalog (FR-05): disetujui, aktif, pemilik aktif. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', RestaurantStatus::Approved)
            ->where('is_active', true)
            ->whereHas('owner', fn (Builder $q) => $q->where('is_active', true));
    }

    public function isVisible(): bool
    {
        return $this->status === RestaurantStatus::Approved
            && $this->is_active
            && $this->owner?->is_active;
    }

    /** Bisa menerima pesanan: tampil di katalog dan sedang buka. */
    public function canAcceptOrders(): bool
    {
        return $this->isVisible() && $this->is_open;
    }

    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk('public')->url($this->logo) : null;
    }

    /** Dua kategori menu terbanyak, mis. "Nasi · Minuman" (butuh relasi menus.category dimuat). */
    public function cuisineLabel(): string
    {
        return $this->menus
            ->countBy(fn (Menu $menu) => $menu->category?->name)
            ->sortDesc()
            ->keys()
            ->filter()
            ->take(2)
            ->join(' · ');
    }

    /** Ikon kategori dominan untuk placeholder gambar. */
    public function iconKey(): string
    {
        $top = $this->menus->countBy(fn (Menu $menu) => $menu->category_id)->sortDesc()->keys()->first();

        return $this->menus->firstWhere('category_id', $top)?->category?->iconKey() ?? 'store';
    }

    /** Tingkat harga 1–3 dari rata-rata harga menu (butuh withAvg('menus', 'price')). */
    public function priceLevel(): int
    {
        $avg = (float) ($this->menus_avg_price ?? 0);

        return match (true) {
            $avg >= 30000 => 3,
            $avg >= 18000 => 2,
            default => 1,
        };
    }

    public function hours(): string
    {
        return substr($this->open_time, 0, 5).'–'.substr($this->close_time, 0, 5);
    }
}

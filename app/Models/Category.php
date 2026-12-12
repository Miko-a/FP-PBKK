<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name'];

    /** Nama ikon SVG (komponen x-icon) untuk kategori ini. */
    public function iconKey(): string
    {
        $name = strtolower($this->name);

        return match (true) {
            str_contains($name, 'nasi') => 'nasi',
            str_contains($name, 'mie'), str_contains($name, 'pasta') => 'mie',
            str_contains($name, 'ayam'), str_contains($name, 'daging') => 'ayam',
            str_contains($name, 'seafood'), str_contains($name, 'ikan') => 'seafood',
            str_contains($name, 'sayur'), str_contains($name, 'sup'), str_contains($name, 'sehat') => 'sayur',
            str_contains($name, 'camilan'), str_contains($name, 'snack') => 'camilan',
            str_contains($name, 'minum') => 'minuman',
            str_contains($name, 'dessert'), str_contains($name, 'kue') => 'dessert',
            default => 'makanan',
        };
    }

    public function menus(): HasMany
    {
        return $this->hasMany(Menu::class);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;

/** Detail restoran: menu per kategori, rating, dan ulasan (FR-06, FR-27). */
class RestaurantController extends Controller
{
    public function show(Restaurant $restaurant)
    {
        abort_unless($restaurant->isVisible(), 404);

        $restaurant->loadAvg('reviews', 'rating')->loadCount('reviews');

        $menus = $restaurant->menus()->with('category')
            ->orderByDesc('is_available')->orderBy('name')->get()
            ->groupBy(fn ($menu) => $menu->category->name)
            ->sortKeys();

        $reviews = $restaurant->reviews()->with('user')->latest()->limit(10)->get();

        return view('restaurants.show', compact('restaurant', 'menus', 'reviews'));
    }
}

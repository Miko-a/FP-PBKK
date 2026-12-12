<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** Katalog restoran + pencarian menu dan filter kategori (FR-05, FR-07). */
class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $categoryId = $request->integer('category') ?: null;
        $searching = $q !== '' || $categoryId;

        $restaurants = Restaurant::visible()
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withAvg('menus', 'price')
            ->with(['menus' => fn ($m) => $m->select('id', 'restaurant_id', 'category_id')->with('category:id,name')])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('name', 'like', "%{$q}%")
                ->orWhereHas('menus', fn ($m) => $m->where('name', 'like', "%{$q}%"))))
            ->when($categoryId, fn ($query) => $query->whereHas('menus', fn ($m) => $m->where('category_id', $categoryId)))
            ->orderByDesc('is_open')
            ->orderByDesc('reviews_avg_rating')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $menus = $searching
            ? Menu::with('restaurant', 'category')
                ->whereHas('restaurant', fn ($r) => $r->visible())
                ->when($q !== '', fn ($query) => $query->where('name', 'like', "%{$q}%"))
                ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
                ->orderByDesc('is_available')
                ->limit(24)
                ->get()
            : collect();

        return view('home', [
            'restaurants' => $restaurants,
            'menus' => $menus,
            'categories' => Category::orderBy('name')->get(),
            'q' => $q,
            'categoryId' => $categoryId,
            'searching' => $searching,
        ]);
    }
}

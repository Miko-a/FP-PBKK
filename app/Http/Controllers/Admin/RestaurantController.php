<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RestaurantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReasonRequest;
use App\Models\Restaurant;
use App\Notifications\RestaurantReviewed;
use Illuminate\Http\Request;

/** Approval restoran (FR-36) dan aktif/nonaktif restoran (FR-37). */
class RestaurantController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');

        $restaurants = Restaurant::with('owner')
            ->withCount('menus')
            ->when(in_array($status, ['pending', 'approved', 'rejected'], true), fn ($q) => $q->where('status', $status))
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 ELSE 1 END")
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.restaurants.index', compact('restaurants', 'status'));
    }

    public function approve(Restaurant $restaurant)
    {
        $restaurant->update(['status' => RestaurantStatus::Approved, 'rejection_reason' => null]);
        $restaurant->owner->notify(new RestaurantReviewed($restaurant));

        return back()->with('success', "{$restaurant->name} disetujui.");
    }

    public function reject(ReasonRequest $request, Restaurant $restaurant)
    {
        $restaurant->update([
            'status' => RestaurantStatus::Rejected,
            'rejection_reason' => $request->validated('reason'),
            'is_open' => false,
        ]);
        $restaurant->owner->notify(new RestaurantReviewed($restaurant));

        return back()->with('success', "{$restaurant->name} ditolak.");
    }

    public function toggleActive(Restaurant $restaurant)
    {
        $restaurant->update(['is_active' => ! $restaurant->is_active]);

        return back()->with('success', "{$restaurant->name} ".($restaurant->is_active ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
    }
}

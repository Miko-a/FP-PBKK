<?php

namespace App\Http\Controllers\Seller;

use App\Enums\RestaurantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\RestaurantRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Profil restoran dan toggle buka/tutup (FR-29, FR-31). */
class RestaurantController extends Controller
{
    public function edit(Request $request)
    {
        return view('seller.restaurant.edit', ['restaurant' => $request->user()->restaurant]);
    }

    public function update(RestaurantRequest $request)
    {
        $restaurant = $request->user()->restaurant;
        $data = $request->validated();

        $attributes = [
            'name' => $data['restaurant_name'],
            'address' => $data['address'],
            'description' => $data['description'] ?? null,
            'open_time' => $data['open_time'],
            'close_time' => $data['close_time'],
        ];

        if ($request->hasFile('logo')) {
            if ($restaurant->logo) {
                Storage::disk('public')->delete($restaurant->logo);
            }
            $attributes['logo'] = $request->file('logo')->store('logos', 'public');
        }

        // Restoran yang ditolak diajukan ulang setelah data diperbaiki (alur A).
        $resubmitted = $restaurant->status === RestaurantStatus::Rejected;
        if ($resubmitted) {
            $attributes['status'] = RestaurantStatus::Pending;
            $attributes['rejection_reason'] = null;
        }

        $restaurant->update($attributes);

        return back()->with('success', $resubmitted
            ? 'Data diperbarui dan diajukan ulang. Tunggu approval super admin.'
            : 'Profil restoran diperbarui.');
    }

    public function toggleOpen(Request $request)
    {
        $restaurant = $request->user()->restaurant;

        if ($restaurant->status !== RestaurantStatus::Approved) {
            return back()->with('error', 'Toko baru bisa dibuka setelah disetujui super admin.');
        }

        $restaurant->update(['is_open' => ! $restaurant->is_open]);

        return back()->with('success', $restaurant->is_open ? 'Toko dibuka. Pembeli bisa memesan.' : 'Toko ditutup.');
    }
}

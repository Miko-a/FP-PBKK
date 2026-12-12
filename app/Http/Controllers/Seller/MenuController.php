<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuRequest;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/** CRUD menu oleh penjual (FR-30). */
class MenuController extends Controller
{
    public function index(Request $request)
    {
        $menus = $request->user()->restaurant->menus()
            ->with('category')
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('seller.menus.index', compact('menus'));
    }

    public function create()
    {
        return view('seller.menus.form', ['menu' => new Menu(['is_available' => true]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(MenuRequest $request)
    {
        $data = $request->safe()->except('photo');
        $data['photo'] = $request->file('photo')?->store('menus', 'public');

        $request->user()->restaurant->menus()->create($data);

        return redirect()->route('seller.menus.index')->with('success', 'Menu ditambahkan.');
    }

    public function edit(Menu $menu)
    {
        Gate::authorize('update', $menu);

        return view('seller.menus.form', ['menu' => $menu, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(MenuRequest $request, Menu $menu)
    {
        Gate::authorize('update', $menu);

        $data = $request->safe()->except('photo');
        if ($request->hasFile('photo')) {
            if ($menu->photo) {
                Storage::disk('public')->delete($menu->photo);
            }
            $data['photo'] = $request->file('photo')->store('menus', 'public');
        }

        $menu->update($data);

        return redirect()->route('seller.menus.index')->with('success', 'Menu diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        Gate::authorize('delete', $menu);

        if ($menu->photo) {
            Storage::disk('public')->delete($menu->photo);
        }
        $menu->delete();

        return back()->with('success', 'Menu dihapus.');
    }

    /** Tandai tersedia / habis dengan satu klik (US-11). */
    public function toggle(Menu $menu)
    {
        Gate::authorize('update', $menu);

        $menu->update(['is_available' => ! $menu->is_available]);

        return back()->with('success', "{$menu->name} ".($menu->is_available ? 'tersedia kembali.' : 'ditandai habis.'));
    }
}

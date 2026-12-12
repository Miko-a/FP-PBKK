<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/** Manajemen pengguna: aktif / nonaktif akun (FR-37). */
class UserController extends Controller
{
    public function index(Request $request)
    {
        $role = $request->query('role');

        $users = User::with('restaurant')
            ->when(in_array($role, ['pembeli', 'penjual', 'admin'], true), fn ($q) => $q->where('role', $role))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users', 'role'));
    }

    public function toggleActive(Request $request, User $user)
    {
        if ($user->role === Role::Admin) {
            return back()->with('error', 'Akun super admin tidak bisa dinonaktifkan.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "Akun {$user->name} ".($user->is_active ? 'diaktifkan kembali.' : 'dinonaktifkan.'));
    }
}

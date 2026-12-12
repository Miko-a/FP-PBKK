<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RestaurantStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\SellerRegisterRequest;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Registrasi terpisah untuk pembeli dan penjual (FR-01). Super admin hanya lewat seeder (FR-03). */
class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request)
    {
        $user = User::create($request->safe()->only('name', 'email', 'phone', 'password') + ['role' => Role::Pembeli]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('success', 'Selamat datang di '.config('app.name').'!');
    }

    public function createSeller()
    {
        return view('auth.register-seller');
    }

    public function storeSeller(SellerRegisterRequest $request)
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data, $request) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
                'role' => Role::Penjual,
            ]);

            $user->restaurant()->create([
                'name' => $data['restaurant_name'],
                'address' => $data['address'],
                'description' => $data['description'] ?? null,
                'open_time' => $data['open_time'],
                'close_time' => $data['close_time'],
                'logo' => $request->file('logo')?->store('logos', 'public'),
                'status' => RestaurantStatus::Pending,
            ]);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('seller.dashboard')
            ->with('success', 'Pendaftaran berhasil. Restoran Anda menunggu approval super admin. Sambil menunggu, Anda bisa menyiapkan menu.');
    }
}

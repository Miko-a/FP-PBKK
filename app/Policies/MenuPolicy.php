<?php

namespace App\Policies;

use App\Models\Menu;
use App\Models\User;

/** Penjual hanya boleh mengelola menu restorannya sendiri (NFR-04). */
class MenuPolicy
{
    public function update(User $user, Menu $menu): bool
    {
        return $user->isPenjual() && $user->restaurant?->id === $menu->restaurant_id;
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $this->update($user, $menu);
    }
}

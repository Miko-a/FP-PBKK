<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman hanya untuk peran tertentu (FR-02).
 * Pemakaian di route: ->middleware('role:penjual') atau 'role:pembeli,admin'.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn ($r) => Role::from($r), $roles);

        abort_unless($user && $user->hasRole(...$allowed), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}

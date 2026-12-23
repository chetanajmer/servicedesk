<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Allow the request only if the user has one of the given roles, e.g. `role:admin,head`.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        if (! $user || ! in_array($user->role, $allowed, true)) {
            abort(403, 'You do not have access to this area.');
        }

        return $next($request);
    }
}

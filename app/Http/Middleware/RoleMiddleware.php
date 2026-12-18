<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $roleId): Response
    {
        $user = $request->user();

        if (
            $user === null
            || (int) $user->role_id !== (int) $roleId
            || $user->status !== 'active'
            || in_array($user->application_status, ['pending', 'rejected', 'archived'], true)
        ) {
            abort(403, 'Unauthorized.');
        }

        return $next($request);
    }
}

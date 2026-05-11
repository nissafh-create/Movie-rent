<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * IsAdmin Middleware
 * 
 * Protects admin routes by verifying the authenticated user has the 'admin' role.
 * If not, the user receives a 403 Forbidden response.
 * 
 * This replaces inline abort_if() checks scattered across admin controllers/routes,
 * centralising the security logic in one reusable place.
 */
class IsAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, 'Access denied. Admin privileges required.');
        }

        return $next($request);
    }
}

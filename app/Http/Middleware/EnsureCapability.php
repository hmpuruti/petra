<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route guard for the capability bitmask. Usage:
 *
 *   Route::resource('donors', DonorController::class)
 *       ->middleware('capability:manage_donors');
 *
 * The capability name maps to the matching App\Enum\Role::CAP_* constant
 * (manage_donors -> CAP_MANAGE_DONORS). Super admins always pass.
 */
class EnsureCapability
{
    public function handle(Request $request, Closure $next, string $capability): Response
    {
        $constant = 'App\\Enum\\Role::CAP_'.strtoupper($capability);

        abort_unless(defined($constant), 500, "Unknown capability [{$capability}].");

        $user = $request->user();

        abort_unless($user && $user->hasCapability(constant($constant)), 403);

        return $next($request);
    }
}

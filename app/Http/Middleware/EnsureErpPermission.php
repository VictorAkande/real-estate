<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage: ->middleware('erp.can:payments.record')
 * Abilities and the roles allowed for each live in config/erp.php.
 */
class EnsureErpPermission
{
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $staff = Auth::guard('erp')->user();

        abort_unless($staff && $staff->allows($ability), 403, 'Your role does not have access to this page.');

        return $next($request);
    }
}

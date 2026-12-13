<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps ERP staff on the change-password page until they replace a password
 * someone else set for them (first login, or after HR reset it).
 */
class EnsureErpPasswordIsChanged
{
    private const ALLOWED = ['erp.account.password', 'erp.account.password.update', 'erp.logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $staff = Auth::guard('erp')->user();

        if ($staff && $staff->must_change_password && ! $request->routeIs(...self::ALLOWED)) {
            return redirect()->route('erp.account.password');
        }

        return $next($request);
    }
}

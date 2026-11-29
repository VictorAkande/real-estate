<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out ERP staff whose account was deactivated while they were logged in.
 */
class EnsureErpStaffIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $staff = Auth::guard('erp')->user();

        if ($staff && ! $staff->is_active) {
            Auth::guard('erp')->logout();
            $request->session()->regenerateToken();

            return redirect()->route('erp.login')->withErrors(['email' => 'Your account has been deactivated.']);
        }

        return $next($request);
    }
}

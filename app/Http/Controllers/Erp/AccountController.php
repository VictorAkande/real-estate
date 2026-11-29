<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(): View
    {
        return view('erp.account.password');
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:erp'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        Auth::guard('erp')->user()->update(['password' => $request->input('password')]);

        return redirect()->route('erp.dashboard')->with('status', 'Your password has been changed.');
    }
}

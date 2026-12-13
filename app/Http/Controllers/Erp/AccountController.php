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
        return view('erp.account.password', ['mustChange' => Auth::guard('erp')->user()->must_change_password]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:erp'],
            'password' => ['required', 'confirmed', 'different:current_password', Password::min(8)],
        ], [
            'password.different' => 'Choose a new password that is different from your current one.',
        ]);

        Auth::guard('erp')->user()->update([
            'password' => $request->input('password'),
            'must_change_password' => false,
        ]);

        return redirect()->route('erp.dashboard')->with('status', 'Your password has been changed.');
    }
}

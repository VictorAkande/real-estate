<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Broadcast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BroadcastController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        Broadcast::create([...$data, 'sent_by' => Auth::guard('erp')->id()]);

        return back()->with('status', 'Message sent to all staff.');
    }

    public function destroy(Broadcast $broadcast): RedirectResponse
    {
        $broadcast->delete();

        return back()->with('status', 'Message removed.');
    }
}

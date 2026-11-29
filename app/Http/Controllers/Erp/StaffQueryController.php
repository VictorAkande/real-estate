<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Staff;
use App\Models\Erp\StaffQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Queries issued to staff, and their responses. */
class StaffQueryController extends Controller
{
    public function index(Request $request): View
    {
        $me = Auth::guard('erp')->user();
        $all = $me->allows('queries.issue');
        $status = $request->input('status');

        $queries = StaffQuery::with(['staff', 'issuer'])
            ->when(! $all, fn ($q) => $q->where('staff_id', $me->id))
            ->when(in_array($status, ['open', 'responded', 'closed'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('erp.queries.index', ['queries' => $queries, 'all' => $all, 'status' => $status]);
    }

    public function create(Request $request): View
    {
        return view('erp.queries.create', [
            'staff' => Staff::where('is_active', true)->where('id', '!=', Auth::guard('erp')->id())->orderBy('name')->get(),
            'selected' => $request->integer('staff_id') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', Rule::exists('erp_staff', 'id'), Rule::notIn([Auth::guard('erp')->id()])],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'respond_by' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $query = StaffQuery::create([...$data, 'issued_by' => Auth::guard('erp')->id()]);

        return redirect()->route('erp.queries.show', $query)->with('status', "Query issued to {$query->staff->name}. They will see it on their dashboard.");
    }

    public function show(StaffQuery $query): View
    {
        $me = Auth::guard('erp')->user();

        abort_unless($me->allows('queries.issue') || $query->staff_id === $me->id, 403);

        return view('erp.queries.show', [
            'query' => $query->load(['staff', 'issuer']),
            'canRespond' => $query->staff_id === $me->id && $query->status === 'open',
            'canClose' => $me->allows('queries.issue') && $query->status !== 'closed' && $query->staff_id !== $me->id,
        ]);
    }

    public function respond(Request $request, StaffQuery $query): RedirectResponse
    {
        abort_unless($query->staff_id === Auth::guard('erp')->id(), 403);

        if ($query->status !== 'open') {
            return back()->withErrors(['response' => 'This query has already been answered.']);
        }

        $data = $request->validate(['response' => ['required', 'string', 'max:10000']]);

        $query->forceFill(['response' => $data['response'], 'responded_at' => now(), 'status' => 'responded'])->save();

        return back()->with('status', 'Your response has been sent.');
    }

    public function close(Request $request, StaffQuery $query): RedirectResponse
    {
        abort_if($query->staff_id === Auth::guard('erp')->id(), 403);

        $data = $request->validate(['outcome' => ['nullable', 'string', 'max:5000']]);

        $query->forceFill(['status' => 'closed', 'outcome' => $data['outcome'] ?? null, 'closed_at' => now()])->save();

        return back()->with('status', 'Query closed.');
    }
}

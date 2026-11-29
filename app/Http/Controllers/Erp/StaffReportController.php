<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Staff;
use App\Models\Erp\StaffReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Weekly reports: staff submit one per week, management reviews them. */
class StaffReportController extends Controller
{
    public function mine(): View
    {
        $me = $this->reporter();
        $week = $this->currentWeek();

        return view('erp.staff-reports.mine', [
            'reports' => $me->weeklyReports()->with('reviewer')->paginate(10),
            'current' => $me->weeklyReports()->whereDate('week_start', $week->toDateString())->first(),
            'week' => $week,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $me = $this->reporter();
        $week = $this->currentWeek();

        $data = $request->validate([
            'accomplishments' => ['required', 'string', 'max:10000'],
            'challenges' => ['nullable', 'string', 'max:10000'],
            'next_week_plan' => ['nullable', 'string', 'max:10000'],
        ]);

        $report = StaffReport::where('staff_id', $me->id)->whereDate('week_start', $week->toDateString())->first();

        if ($report?->reviewed_at) {
            return back()->withErrors(['accomplishments' => "This week's report has already been reviewed, so it can't be changed."]);
        }

        if ($report) {
            $report->update($data);
        } else {
            StaffReport::create([...$data, 'staff_id' => $me->id, 'week_start' => $week->toDateString()]);
        }

        return back()->with('status', 'Weekly report '.($report ? 'updated' : 'submitted').'.');
    }

    public function index(Request $request): View
    {
        $week = $request->filled('week')
            ? Carbon::parse($request->input('week'))->startOfWeek(Carbon::MONDAY)
            : $this->currentWeek();

        $reports = StaffReport::with(['staff', 'reviewer'])->whereDate('week_start', $week->toDateString())->get()->keyBy('staff_id');

        $expected = Staff::whereIn('role', config('erp.attendance_roles'))->where('is_active', true)->orderBy('name')->get();

        return view('erp.staff-reports.index', ['week' => $week, 'reports' => $reports, 'expected' => $expected]);
    }

    public function show(StaffReport $report): View
    {
        $me = Auth::guard('erp')->user();

        abort_unless($me->allows('staff_reports.review') || $report->staff_id === $me->id, 403);

        return view('erp.staff-reports.show', ['report' => $report->load(['staff', 'reviewer']), 'canReview' => $me->allows('staff_reports.review') && $report->staff_id !== $me->id]);
    }

    public function review(Request $request, StaffReport $report): RedirectResponse
    {
        abort_if($report->staff_id === Auth::guard('erp')->id(), 403, "You can't review your own report.");

        $data = $request->validate(['review_comment' => ['nullable', 'string', 'max:5000']]);

        $report->forceFill([
            'review_comment' => $data['review_comment'] ?? null,
            'reviewed_by' => Auth::guard('erp')->id(),
            'reviewed_at' => now(),
        ])->save();

        return redirect()->route('erp.staff-reports.index', ['week' => $report->week_start->toDateString()])->with('status', "{$report->staff->name}'s report marked as reviewed.");
    }

    private function reporter(): Staff
    {
        $me = Auth::guard('erp')->user();
        abort_unless($me->takesAttendance(), 403, 'Your role does not submit weekly reports.');

        return $me;
    }

    private function currentWeek(): Carbon
    {
        return now(config('erp.timezone'))->startOfWeek(Carbon::MONDAY)->startOfDay();
    }
}

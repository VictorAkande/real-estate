<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Attendance;
use App\Models\Erp\Broadcast;
use App\Models\Erp\Client;
use App\Models\Erp\Estate;
use App\Models\Erp\Payment;
use App\Models\Erp\Plot;
use App\Models\Erp\Purchase;
use App\Models\Erp\Site;
use App\Models\Erp\Staff;
use App\Models\Erp\StaffQuery;
use App\Models\Erp\StaffReport;
use App\Support\Erp\Reports;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View|RedirectResponse
    {
        $staff = Auth::guard('erp')->user();

        // The Attendance account is a shared front-desk kiosk.
        if ($staff->role === 'attendance') {
            return redirect()->route('erp.attendance.kiosk');
        }

        $data = [
            'staff' => $staff,
            'broadcasts' => Broadcast::with('sender')->latest()->take(5)->get(),
        ];

        $data['takesAttendance'] = $staff->takesAttendance();

        if ($data['takesAttendance']) {
            $week = now(config('erp.timezone'))->startOfWeek(Carbon::MONDAY)->toDateString();
            $data['myAttendance'] = $staff->todaysAttendance();
            $data['myOpenQueries'] = $staff->queries()->where('status', 'open')->get();
            $data['myReportThisWeek'] = StaffReport::where('staff_id', $staff->id)->whereDate('week_start', $week)->exists();
        }

        if ($staff->allows('attendance.view')) {
            $todays = Attendance::with('staff')->whereDate('date', Attendance::today())->orderBy('clock_in_at')->get();
            $data['attendanceToday'] = $todays;
            $data['attendanceExpected'] = Staff::whereIn('role', config('erp.attendance_roles'))->where('is_active', true)->count();
        }

        if ($staff->allows('queries.issue')) {
            $data['queriesAwaiting'] = StaffQuery::where('status', 'responded')->count();
        }

        if ($staff->allows('stock.manage') || $staff->allows('stock.record')) {
            $data['mySites'] = Site::visibleTo($staff)->where('status', 'active')->orderBy('name')->get()
                ->map(fn (Site $site) => (object) ['site' => $site, 'low' => $site->stockLevels()->where('low', true)->count()]);
        }

        if ($staff->allows('estates.view') || $staff->allows('clients.view') || $staff->allows('payments.view')) {
            $data['stats'] = [
                'estates' => Estate::count(),
                'clients' => Client::count(),
                'plots' => Plot::count(),
                'plots_allocated' => Plot::allocated()->count(),
                'plots_available' => Plot::available()->count(),
                'transactions' => Payment::count(),
                'transactions_value' => (float) Payment::sum('amount'),
                'month_transactions' => Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                'month_value' => (float) Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
            ];
        }

        if ($staff->allows('payments.view')) {
            $data['recentPayments'] = Payment::with('purchase.client', 'purchase.estate')->latest()->take(6)->get();
        }

        if ($staff->allows('reports.defaulters')) {
            $data['defaultersCount'] = Purchase::notCancelled()->withSum('payments', 'amount')->get()
                ->filter->isDefaulter()->count();
        }

        if ($staff->allows('reports.sales')) {
            $data['salesTop'] = Reports::salesPerformance()->take(5);
        }

        return view('erp.dashboard', $data);
    }
}

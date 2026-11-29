<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Attendance;
use App\Models\Erp\Staff;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Staff records: the HR view of everyone, managers and drivers. */
class HrController extends Controller
{
    private const GROUPS = [
        'staff' => ['Staff Records', null],
        'managers' => ['Managers', ['manager', 'head_admin']],
        'drivers' => ['Company Drivers', ['driver']],
    ];

    public function index(Request $request, string $group = 'staff'): View
    {
        [$title, $roles] = self::GROUPS[$group];
        $search = trim((string) $request->input('q'));

        $members = Staff::query()
            ->when($roles, fn ($q) => $q->whereIn('role', $roles))
            ->when($request->filled('department'), fn ($q) => $q->where('department', $request->input('department')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('staff_no', 'like', "%{$search}%")
                ->orWhere('job_title', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        $todayIn = Attendance::where('date', Attendance::today())->pluck('staff_id')->flip();

        return view('erp.hr.index', [
            'members' => $members,
            'title' => $title,
            'group' => $group,
            'search' => $search,
            'todayIn' => $todayIn,
            'departments' => Staff::whereNotNull('department')->distinct()->orderBy('department')->pluck('department'),
        ]);
    }

    public function show(Request $request, Staff $staff): View
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->input('month'))
            ? Carbon::createFromFormat('Y-m-d', $request->input('month').'-01', config('erp.timezone'))->startOfMonth()
            : now(config('erp.timezone'))->startOfMonth();

        $attendance = $staff->attendances()
            ->whereDate('date', '>=', $month->toDateString())
            ->whereDate('date', '<=', $month->copy()->endOfMonth()->toDateString())
            ->orderBy('date')
            ->get();

        return view('erp.hr.show', [
            'member' => $staff,
            'month' => $month,
            'attendance' => $attendance,
            'reports' => $staff->weeklyReports()->with('reviewer')->take(8)->get(),
            'queries' => $staff->queries()->with('issuer')->take(10)->get(),
        ]);
    }
}

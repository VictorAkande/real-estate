<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Attendance;
use App\Models\Erp\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /** Clock in or out from your own dashboard. */
    public function clock(Request $request): RedirectResponse
    {
        $staff = Auth::guard('erp')->user();

        abort_unless($staff->takesAttendance(), 403, 'Your role does not clock in.');

        [$row, $what] = Attendance::toggle($staff, 'self', $request->ip());

        return back()->with('status', $this->message($staff, $row, $what));
    }

    /** Daily attendance for everyone who clocks in. */
    public function index(Request $request): View
    {
        $date = $request->filled('date')
            ? Carbon::parse($request->input('date'))->toDateString()
            : Attendance::today();

        $records = Attendance::where('date', $date)->get()->keyBy('staff_id');

        $staff = Staff::whereIn('role', config('erp.attendance_roles'))
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('erp.attendance.index', [
            'date' => Carbon::parse($date),
            'staff' => $staff,
            'records' => $records,
            'present' => $records->count(),
            'late' => $records->filter->isLate()->count(),
        ]);
    }

    /** Front-desk kiosk for the Attendance account: staff sign in/out with their own email and password. */
    public function kiosk(): View
    {
        $today = Attendance::with('staff')->whereDate('date', Attendance::today())->latest('updated_at')->take(15)->get();

        return view('erp.attendance.kiosk', ['today' => $today]);
    }

    public function kioskStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'erp-kiosk|'.strtolower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'Too many attempts. Try again in '.RateLimiter::availableIn($key).' seconds.']);
        }

        $staff = Staff::where('email', $data['email'])->where('is_active', true)->first();

        if (! $staff || ! Hash::check($data['password'], $staff->password)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['email' => 'Email or password is wrong.']);
        }

        RateLimiter::clear($key);

        if (! $staff->takesAttendance()) {
            throw ValidationException::withMessages(['email' => "{$staff->roleLabel()} accounts don't clock in."]);
        }

        [$row, $what] = Attendance::toggle($staff, 'kiosk', $request->ip());

        return redirect()->route('erp.attendance.kiosk')->with('status', $this->message($staff, $row, $what));
    }

    private function message(Staff $staff, Attendance $row, string $what): string
    {
        return match ($what) {
            'in' => "{$staff->name} signed in at {$row->clockInLocal()->format('g:ia')}".($row->isLate() ? ' (late).' : '.'),
            'out' => "{$staff->name} signed out at {$row->clockOutLocal()->format('g:ia')}. Hours today: {$row->hoursWorked()}.",
            default => "{$staff->name} has already signed in and out today.",
        };
    }
}

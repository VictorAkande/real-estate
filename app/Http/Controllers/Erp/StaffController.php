<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $staff = Staff::query()
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->input('role')))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('erp.staff.index', ['staffMembers' => $staff, 'roles' => Staff::roles()]);
    }

    public function create(): View
    {
        return view('erp.staff.form', ['member' => new Staff(['is_active' => true]), 'roles' => $this->assignableRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        // HR chose this password, so the new staff member picks their own at first login.
        Staff::create([...$data, 'must_change_password' => true]);

        return redirect()->route('erp.staff.index')->with('status', "Account created for {$data['name']}. Share the password with them privately.");
    }

    public function edit(Staff $staff): View
    {
        $this->guardMdAccounts($staff);

        return view('erp.staff.form', ['member' => $staff, 'roles' => $this->assignableRoles()]);
    }

    public function update(Request $request, Staff $staff): RedirectResponse
    {
        $this->guardMdAccounts($staff);

        $data = $this->validated($request, $staff);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        // A password HR resets for someone else must be replaced at their next login.
        if (isset($data['password']) && ! $staff->is(Auth::guard('erp')->user())) {
            $data['must_change_password'] = true;
        }

        if ($staff->is(Auth::guard('erp')->user())) {
            // Stop people locking themselves out or changing their own role.
            $data['is_active'] = true;
            $data['role'] = $staff->role;
        }

        $staff->update($data);

        return redirect()->route('erp.staff.index')->with('status', "{$staff->name}'s account was updated.");
    }

    private function validated(Request $request, ?Staff $staff = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('erp_staff', 'email')->ignore($staff)],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_keys($this->assignableRoles()))],
            'password' => [$staff ? 'nullable' : 'required', Password::min(8)],
            'is_active' => ['sometimes', 'boolean'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'date_employed' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'next_of_kin_name' => ['nullable', 'string', 'max:255'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:30'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'license_expiry' => ['nullable', 'date'],
            'vehicle' => ['nullable', 'string', 'max:255'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    /** Only the MD can create or promote someone to MD. */
    private function assignableRoles(): array
    {
        $roles = Staff::roles();

        if (! Auth::guard('erp')->user()->isMd()) {
            unset($roles['md']);
        }

        return $roles;
    }

    private function guardMdAccounts(Staff $staff): void
    {
        abort_if($staff->isMd() && ! Auth::guard('erp')->user()->isMd(), 403, 'Only the Managing Director can change MD accounts.');
    }
}

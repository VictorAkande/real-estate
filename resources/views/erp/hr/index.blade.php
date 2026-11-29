@extends('erp.layouts.app', ['heading' => $title, 'subheading' => $group === 'drivers' ? 'Company drivers, their licences and vehicles.' : 'Employee records and today\'s attendance.'])

@section('actions')
    @if (auth('erp')->user()->allows('staff.manage'))
        <a class="btn btn-danger" href="{{ route('erp.staff.create') }}">Add staff</a>
    @endif
@endsection

@section('content')
<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-5"><input class="form-control" name="q" value="{{ $search }}" placeholder="Search name, email, staff no. or job title"></div>
        @if ($group === 'staff' && $departments->isNotEmpty())
            <div class="col-md-4">
                <select name="department" class="form-select">
                    <option value="">All departments</option>
                    @foreach ($departments as $d)<option @selected(request('department') === $d)>{{ $d }}</option>@endforeach
                </select>
            </div>
        @endif
        <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Search</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Staff no.</th><th>Name</th><th>Role</th>
                    @if ($group === 'drivers')
                        <th>Licence</th><th>Expires</th><th>Vehicle</th>
                    @else
                        <th>Job title</th><th>Department</th><th>Phone</th>
                    @endif
                    <th>Today</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
            @forelse ($members as $m)
                <tr>
                    <td>{{ $m->staff_no }}</td>
                    <td><a class="fw-semibold" href="{{ route('erp.hr.show', $m) }}">{{ $m->name }}</a></td>
                    <td>{{ $m->roleLabel() }}</td>
                    @if ($group === 'drivers')
                        <td>{{ $m->license_number ?: '—' }}</td>
                        <td>
                            {{ $m->license_expiry?->format('d M Y') ?? '—' }}
                            @if ($m->licenseExpiresSoon())<span class="badge erp-badge-overdue">{{ $m->license_expiry->isPast() ? 'Expired' : 'Expires soon' }}</span>@endif
                        </td>
                        <td>{{ $m->vehicle ?: '—' }}</td>
                    @else
                        <td>{{ $m->job_title }}</td>
                        <td>{{ $m->department }}</td>
                        <td>{{ $m->phone }}</td>
                    @endif
                    <td>
                        @if (! $m->takesAttendance())
                            <span class="text-muted">—</span>
                        @elseif (isset($todayIn[$m->id]))
                            <span class="badge erp-badge-completed">In</span>
                        @else
                            <span class="badge text-bg-light">Not in</span>
                        @endif
                    </td>
                    <td>{!! $m->is_active ? '<span class="badge erp-badge-completed">Active</span>' : '<span class="badge text-bg-secondary">Deactivated</span>' !!}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-muted">No records found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $members->links() }}
</div>
@endsection

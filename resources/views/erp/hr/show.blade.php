@extends('erp.layouts.app', ['heading' => $member->name, 'subheading' => $member->staff_no.' · '.$member->roleLabel().($member->job_title ? ' · '.$member->job_title : '')])

@php $me = auth('erp')->user(); @endphp

@section('actions')
    <div class="d-flex gap-2">
        @if ($me->allows('staff.manage') && (! $member->isMd() || $me->isMd()))
            <a class="btn btn-outline-secondary" href="{{ route('erp.staff.edit', $member) }}">Edit record</a>
        @endif
        @if ($me->allows('queries.issue') && ! $member->is($me))
            <a class="btn btn-danger" href="{{ route('erp.queries.create', ['staff_id' => $member->id]) }}">Issue query</a>
        @endif
    </div>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-4 d-flex flex-column gap-4">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Details</h2>
            <dl class="row small mb-0">
                @foreach (array_filter([
                    'Email' => $member->email,
                    'Phone' => $member->phone,
                    'Department' => $member->department,
                    'Employed' => $member->date_employed?->format('d M Y'),
                    'Address' => $member->address,
                    'Next of kin' => trim($member->next_of_kin_name.' '.$member->next_of_kin_phone),
                    "Driver's licence" => $member->license_number ? $member->license_number.($member->license_expiry ? ', expires '.$member->license_expiry->format('d M Y') : '') : null,
                    'Vehicle' => $member->vehicle,
                    'Account' => $member->is_active ? 'Active' : 'Deactivated',
                    'Last sign-in' => $member->last_login_at?->timezone(config('erp.timezone'))->format('d M Y, g:ia') ?? 'Never',
                ]) as $label => $value)
                    <dt class="col-5 text-muted fw-normal">{{ $label }}</dt><dd class="col-7">{{ $value }}</dd>
                @endforeach
            </dl>
        </div>

        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Queries</h2>
            @forelse ($queries as $q)
                <div class="border-bottom py-2">
                    <a href="{{ route('erp.queries.show', $q) }}">{{ $q->subject }}</a>
                    <div class="small text-muted">{{ $q->created_at->format('d M Y') }} · {{ ucfirst($q->status) }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">No queries.</p>
            @endforelse
        </div>
    </div>

    <div class="col-xl-8 d-flex flex-column gap-4">
        <div class="erp-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h2 class="h6 fw-bold mb-0">Attendance · {{ $month->format('F Y') }}</h2>
                <form method="GET" class="d-flex gap-2">
                    <input class="form-control form-control-sm" type="month" name="month" value="{{ $month->format('Y-m') }}">
                    <button class="btn btn-sm btn-outline-secondary">Show</button>
                </form>
            </div>
            <p class="small text-muted">{{ $attendance->count() }} days signed in · {{ $attendance->filter->isLate()->count() }} late · {{ number_format($attendance->sum(fn ($a) => $a->hoursWorked() ?? 0), 1) }} hours</p>
            <div class="table-responsive" style="max-height: 380px;">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Date</th><th>In</th><th>Out</th><th class="text-end">Hours</th></tr></thead>
                    <tbody>
                    @forelse ($attendance as $a)
                        <tr>
                            <td>{{ $a->date->format('D d M') }}</td>
                            <td>{{ $a->clockInLocal()->format('g:ia') }} @if ($a->isLate())<span class="badge erp-badge-overdue">Late</span>@endif</td>
                            <td>{{ $a->clockOutLocal()?->format('g:ia') ?? '—' }}</td>
                            <td class="text-end">{{ $a->hoursWorked() ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">No attendance this month.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Recent weekly reports</h2>
            @forelse ($reports as $r)
                <div class="border-bottom py-2 d-flex justify-content-between">
                    <a href="{{ route('erp.staff-reports.show', $r) }}">Week of {{ $r->weekLabel() }}</a>
                    @if ($r->reviewed_at)<span class="badge erp-badge-completed">Reviewed</span>@else<span class="badge erp-badge-pending">Awaiting review</span>@endif
                </div>
            @empty
                <p class="text-muted mb-0">No reports submitted.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

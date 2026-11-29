@extends('erp.layouts.app', ['heading' => 'Staff Attendance', 'subheading' => $date->format('l, d F Y')])

@section('content')
<div class="row g-3 mb-4">
    @foreach ([['Signed in', $present.' of '.$staff->count()], ['Late', $late], ['Not signed in', max(0, $staff->count() - $present)]] as [$label, $value])
        <div class="col-md-4"><div class="erp-card erp-stat p-3"><div class="label">{{ $label }}</div><div class="value">{{ $value }}</div></div></div>
    @endforeach
</div>
<div class="erp-card p-4">
    <form class="d-flex gap-2 mb-3" method="GET">
        <input class="form-control" style="max-width: 220px" type="date" name="date" value="{{ $date->toDateString() }}">
        <button class="btn btn-outline-secondary">Show day</button>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Staff</th><th>Role</th><th>Signed in</th><th>Signed out</th><th class="text-end">Hours</th><th>Via</th></tr></thead>
            <tbody>
            @foreach ($staff as $s)
                @php $a = $records[$s->id] ?? null; @endphp
                <tr class="{{ $a ? '' : 'text-muted' }}">
                    <td>@if (auth('erp')->user()->allows('hr.view'))<a href="{{ route('erp.hr.show', $s) }}">{{ $s->name }}</a>@else{{ $s->name }}@endif</td>
                    <td>{{ $s->roleLabel() }}</td>
                    <td>
                        @if ($a)
                            {{ $a->clockInLocal()->format('g:ia') }} @if ($a->isLate())<span class="badge erp-badge-overdue">Late</span>@endif
                        @else
                            Not signed in
                        @endif
                    </td>
                    <td>{{ $a?->clockOutLocal()?->format('g:ia') ?? '—' }}</td>
                    <td class="text-end">{{ $a?->hoursWorked() ?? '—' }}</td>
                    <td>{{ $a ? ucfirst($a->clock_in_via) : '' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <p class="small text-muted mb-0">Late means signed in after {{ config('erp.late_after') }}. Times are {{ config('erp.timezone') }}.</p>
</div>
@endsection

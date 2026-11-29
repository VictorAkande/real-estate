@extends('erp.layouts.app', ['heading' => 'Staff Weekly Reports', 'subheading' => 'Week of '.$week->format('d M').' – '.$week->copy()->addDays(6)->format('d M Y')])

@section('content')
<div class="erp-card p-4">
    <form class="d-flex gap-2 mb-3 flex-wrap" method="GET">
        <a class="btn btn-outline-secondary" href="{{ route('erp.staff-reports.index', ['week' => $week->copy()->subWeek()->toDateString()]) }}">← Previous week</a>
        <input class="form-control" style="max-width: 200px" type="date" name="week" value="{{ $week->toDateString() }}">
        <button class="btn btn-outline-secondary">Go</button>
        <a class="btn btn-outline-secondary" href="{{ route('erp.staff-reports.index', ['week' => $week->copy()->addWeek()->toDateString()]) }}">Next week →</a>
    </form>
    <p class="small text-muted">{{ $reports->count() }} of {{ $expected->count() }} staff have submitted.</p>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Staff</th><th>Role</th><th>Submitted</th><th>Review</th><th></th></tr></thead>
            <tbody>
            @foreach ($expected as $s)
                @php $r = $reports[$s->id] ?? null; @endphp
                <tr>
                    <td>{{ $s->name }}</td>
                    <td>{{ $s->roleLabel() }}</td>
                    <td>{!! $r ? e($r->created_at->timezone(config('erp.timezone'))->format('D d M, g:ia')) : '<span class="badge erp-badge-overdue">Not submitted</span>' !!}</td>
                    <td>@if ($r?->reviewed_at)<span class="badge erp-badge-completed">Reviewed by {{ $r->reviewer?->name }}</span>@elseif ($r)<span class="badge erp-badge-pending">Awaiting review</span>@endif</td>
                    <td class="text-end">@if ($r)<a href="{{ route('erp.staff-reports.show', $r) }}">Read</a>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@extends('erp.layouts.app', ['heading' => 'My Weekly Reports', 'subheading' => 'One report per week (Monday to Sunday).'])

@section('content')
<div class="row g-4">
    <div class="col-xl-7">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-1">This week · {{ $week->format('d M') }} – {{ $week->copy()->addDays(6)->format('d M Y') }}</h2>
            @if ($current?->reviewed_at)
                <div class="alert alert-success mt-3 mb-0">Reviewed by {{ $current->reviewer?->name }}. {{ $current->review_comment }}</div>
            @else
                <p class="small text-muted">{{ $current ? 'Submitted. You can still edit it until it is reviewed.' : 'Not submitted yet.' }}</p>
                <form method="POST" action="{{ route('erp.staff-reports.store') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label" for="accomplishments">What you did this week</label>
                        <textarea class="form-control" id="accomplishments" name="accomplishments" rows="6" required>{{ old('accomplishments', $current?->accomplishments) }}</textarea>
                    </div>
                    <div>
                        <label class="form-label" for="challenges">Challenges</label>
                        <textarea class="form-control" id="challenges" name="challenges" rows="3">{{ old('challenges', $current?->challenges) }}</textarea>
                    </div>
                    <div>
                        <label class="form-label" for="next_week_plan">Plan for next week</label>
                        <textarea class="form-control" id="next_week_plan" name="next_week_plan" rows="3">{{ old('next_week_plan', $current?->next_week_plan) }}</textarea>
                    </div>
                    <div><button class="btn btn-danger">{{ $current ? 'Update report' : 'Submit report' }}</button></div>
                </form>
            @endif
        </div>
    </div>
    <div class="col-xl-5">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Past reports</h2>
            @forelse ($reports as $r)
                <div class="border-bottom py-2 d-flex justify-content-between">
                    <a href="{{ route('erp.staff-reports.show', $r) }}">{{ $r->weekLabel() }}</a>
                    @if ($r->reviewed_at)<span class="badge erp-badge-completed">Reviewed</span>@else<span class="badge erp-badge-pending">Awaiting review</span>@endif
                </div>
            @empty
                <p class="text-muted mb-0">None yet.</p>
            @endforelse
            {{ $reports->links() }}
        </div>
    </div>
</div>
@endsection

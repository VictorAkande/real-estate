@extends('erp.layouts.app', ['heading' => 'Weekly report · '.$report->staff->name, 'subheading' => 'Week of '.$report->weekLabel()])

@section('content')
<div class="erp-card p-4" style="max-width: 900px;">
    @foreach (['What they did this week' => $report->accomplishments, 'Challenges' => $report->challenges, 'Plan for next week' => $report->next_week_plan] as $label => $text)
        <h2 class="h6 fw-bold">{{ $label }}</h2>
        <p style="white-space: pre-line;">{{ $text ?: '—' }}</p>
    @endforeach
    <p class="small text-muted">Submitted {{ $report->created_at->timezone(config('erp.timezone'))->format('d M Y, g:ia') }}{{ $report->updated_at->ne($report->created_at) ? ', last edited '.$report->updated_at->timezone(config('erp.timezone'))->format('d M Y, g:ia') : '' }}</p>

    <hr>
    @if ($report->reviewed_at)
        <div class="alert alert-success mb-0">Reviewed by {{ $report->reviewer?->name }} on {{ $report->reviewed_at->timezone(config('erp.timezone'))->format('d M Y') }}.@if ($report->review_comment)<div class="mt-1" style="white-space: pre-line;">{{ $report->review_comment }}</div>@endif</div>
    @elseif ($canReview)
        <form method="POST" action="{{ route('erp.staff-reports.review', $report) }}" class="d-grid gap-2">
            @csrf
            <label class="form-label" for="review_comment">Comment (optional)</label>
            <textarea class="form-control" id="review_comment" name="review_comment" rows="3"></textarea>
            <div><button class="btn btn-danger">Mark as reviewed</button></div>
        </form>
    @else
        <p class="text-muted mb-0">Awaiting review.</p>
    @endif
</div>
@endsection

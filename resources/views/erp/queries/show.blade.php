@extends('erp.layouts.app', ['heading' => $query->subject, 'subheading' => 'Query to '.$query->staff->name.' · issued by '.($query->issuer?->name ?? 'management').' on '.$query->created_at->format('d M Y')])

@section('content')
<div class="erp-card p-4" style="max-width: 900px;">
    <div class="mb-3">@include('erp.queries.status', ['q' => $query]) @if ($query->respond_by)<span class="small text-muted ms-2">Respond by {{ $query->respond_by->format('d M Y') }}</span>@endif</div>
    <p style="white-space: pre-line;">{{ $query->body }}</p>

    <hr>
    <h2 class="h6 fw-bold">Response</h2>
    @if ($query->response)
        <p style="white-space: pre-line;">{{ $query->response }}</p>
        <p class="small text-muted">Responded {{ $query->responded_at->timezone(config('erp.timezone'))->format('d M Y, g:ia') }}</p>
    @elseif ($canRespond)
        <form method="POST" action="{{ route('erp.queries.respond', $query) }}" class="d-grid gap-2">
            @csrf
            <textarea class="form-control" name="response" rows="6" required>{{ old('response') }}</textarea>
            <div><button class="btn btn-danger">Send response</button></div>
        </form>
    @else
        <p class="text-muted">No response yet.</p>
    @endif

    @if ($query->status === 'closed')
        <hr>
        <h2 class="h6 fw-bold">Outcome</h2>
        <p style="white-space: pre-line;">{{ $query->outcome ?: 'Closed with no further action recorded.' }}</p>
        <p class="small text-muted">Closed {{ $query->closed_at->timezone(config('erp.timezone'))->format('d M Y') }}</p>
    @elseif ($canClose)
        <hr>
        <form method="POST" action="{{ route('erp.queries.close', $query) }}" class="d-grid gap-2">
            @csrf
            <label class="form-label" for="outcome">Close the query, with the outcome (optional)</label>
            <textarea class="form-control" id="outcome" name="outcome" rows="3" placeholder="e.g. Explanation accepted. Warning noted on file."></textarea>
            <div><button class="btn btn-outline-danger">Close query</button></div>
        </form>
    @endif
</div>
@endsection

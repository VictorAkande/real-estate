@extends('erp.layouts.app', ['heading' => $all ? 'Staff Queries' : 'My Queries', 'subheading' => $all ? 'Queries issued to staff and their responses.' : 'Queries issued to you.'])

@section('actions')
    @if ($all)<a class="btn btn-danger" href="{{ route('erp.queries.create') }}">Issue query</a>@endif
@endsection

@section('content')
<div class="erp-card p-4">
    <div class="d-flex gap-2 mb-3 flex-wrap">
        @foreach (['' => 'All', 'open' => 'Awaiting response', 'responded' => 'Answered', 'closed' => 'Closed'] as $k => $l)
            <a class="btn btn-sm {{ (string) $status === $k ? 'btn-dark' : 'btn-outline-secondary' }}" href="{{ route('erp.queries.index', array_filter(['status' => $k])) }}">{{ $l }}</a>
        @endforeach
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Subject</th>@if ($all)<th>Staff</th>@endif<th>Issued by</th><th>Issued</th><th>Respond by</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($queries as $q)
                <tr>
                    <td><a class="fw-semibold" href="{{ route('erp.queries.show', $q) }}">{{ $q->subject }}</a></td>
                    @if ($all)<td>{{ $q->staff->name }}</td>@endif
                    <td>{{ $q->issuer?->name }}</td>
                    <td>{{ $q->created_at->format('d M Y') }}</td>
                    <td>{{ $q->respond_by?->format('d M Y') ?? '—' }}</td>
                    <td>@include('erp.queries.status', ['q' => $q])</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">No queries.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $queries->links() }}
</div>
@endsection

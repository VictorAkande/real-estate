@extends('erp.layouts.app', ['heading' => 'Sites & Stock', 'subheading' => 'Construction materials received, issued and on hand at each site.'])

@section('actions')
    @if ($me->allows('stock.manage'))
        <a class="btn btn-danger" href="{{ route('erp.sites.create') }}">Add site</a>
    @endif
@endsection

@section('content')
<div class="erp-card p-4">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Site</th><th>Location</th><th>Estate</th><th>Supervisor</th><th class="text-end">Entries</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($sites as $site)
                <tr>
                    <td><a class="fw-semibold" href="{{ route('erp.sites.show', $site) }}">{{ $site->name }}</a></td>
                    <td>{{ $site->location }}</td>
                    <td>{{ $site->estate?->name ?? '—' }}</td>
                    <td>{{ $site->supervisor?->name ?? 'Not assigned' }}</td>
                    <td class="text-end">{{ $site->movements_count }}</td>
                    <td>{{ ucfirst($site->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">{{ $me->allows('stock.manage') ? 'No sites yet.' : 'No sites are assigned to you yet. Ask the Head of Administration to assign one.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

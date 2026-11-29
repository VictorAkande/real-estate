@extends('erp.layouts.app', ['heading' => 'Estates', 'subheading' => 'Each estate with its clients, plots and allocation.'])

@section('actions')
    @if (auth('erp')->user()->allows('estates.manage'))
        <a class="btn btn-danger" href="{{ route('erp.estates.create') }}">Add estate</a>
    @endif
@endsection

@section('content')
<div class="erp-card p-4">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Estate</th><th>Address</th><th class="text-end">Clients</th><th class="text-end">Plots</th><th class="text-end">Allocated</th><th class="text-end">Available</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($estates as $estate)
                <tr>
                    <td><a class="fw-semibold" href="{{ route('erp.estates.show', $estate) }}">{{ $estate->name }}</a></td>
                    <td>{{ $estate->address }}</td>
                    <td class="text-end">{{ $estate->clients_count }}</td>
                    <td class="text-end">{{ $estate->plots_count }}</td>
                    <td class="text-end">{{ $estate->allocated_plots_count }}</td>
                    <td class="text-end">{{ $estate->available_plots_count }}</td>
                    <td>{{ ucfirst($estate->status) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No estates yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

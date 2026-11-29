@extends('erp.layouts.app', ['heading' => 'Client Accounts', 'subheading' => 'Registered clients, their transactions and payments.'])

@section('actions')
    @if (auth('erp')->user()->allows('clients.manage'))
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('erp.clients.import') }}">Upload existing clients</a>
            <a class="btn btn-danger" href="{{ route('erp.clients.create') }}">Add client</a>
        </div>
    @endif
@endsection

@section('content')
@if (session('import_errors'))
    <div class="alert alert-warning">
        <div class="fw-semibold mb-1">Some rows were skipped:</div>
        <ul class="mb-0 small">@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach ([
        ['Registered clients', number_format($summary['clients'])],
        ['Total transactions', number_format($summary['transactions'])],
        ['Value of transactions', '₦'.number_format($summary['value'], 2)],
        ['This month', number_format($summary['month_transactions']).' · ₦'.number_format($summary['month_value'], 2)],
    ] as [$label, $value])
        <div class="col-sm-6 col-xl-3"><div class="erp-card erp-stat p-3 h-100"><div class="label">{{ $label }}</div><div class="value">{{ $value }}</div></div></div>
    @endforeach
</div>

<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-5"><input class="form-control" name="q" value="{{ $search }}" placeholder="Search name, email, phone or client no."></div>
        <div class="col-md-4">
            <select name="estate_id" class="form-select">
                <option value="">All estates</option>
                @foreach ($estates as $e)
                    <option value="{{ $e->id }}" @selected($estateId === $e->id)>{{ $e->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><button class="btn btn-outline-secondary w-100">Search</button></div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Client no.</th><th>Name</th><th>Phone</th><th>Email</th><th class="text-end">Purchases</th><th class="text-end">Total paid</th></tr></thead>
            <tbody>
            @forelse ($clients as $client)
                <tr>
                    <td>{{ $client->client_no }}</td>
                    <td><a class="fw-semibold" href="{{ route('erp.clients.show', $client) }}">{{ $client->full_name }}</a></td>
                    <td>{{ $client->phone }}</td>
                    <td>{{ $client->email }}</td>
                    <td class="text-end">{{ $client->purchases_count }}</td>
                    <td class="text-end">@naira($client->total_paid)</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">No clients found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $clients->links() }}
</div>
@endsection

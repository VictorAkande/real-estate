@extends('erp.layouts.app', ['heading' => 'Transactions & Bank Tellers', 'subheading' => 'Every payment recorded by the Accountant, with its proof of payment.'])

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="erp-card erp-stat p-3"><div class="label">Transactions (filtered)</div><div class="value">{{ number_format($count) }}</div></div></div>
    <div class="col-md-6"><div class="erp-card erp-stat p-3"><div class="label">Value (filtered)</div><div class="value">@naira($value)</div></div></div>
</div>
<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-md-4">
            <select name="estate_id" class="form-select">
                <option value="">All estates</option>
                @foreach ($estates as $e)
                    <option value="{{ $e->id }}" @selected($estateId === $e->id)>{{ $e->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3"><input class="form-control" type="date" name="from" value="{{ request('from') }}" title="From"></div>
        <div class="col-md-3"><input class="form-control" type="date" name="to" value="{{ request('to') }}" title="To"></div>
        <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Receipt</th><th>Date</th><th>Client</th><th>Property</th><th>Method</th><th>Teller</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($payments as $p)
                <tr>
                    <td><a class="fw-semibold" href="{{ route('erp.payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
                    <td>{{ $p->payment_date->format('d M Y') }}</td>
                    <td>{{ $p->purchase->client->full_name }}</td>
                    <td>{{ $p->purchase->estate->name }}{{ $p->purchase->plot ? ' · Plot '.$p->purchase->plot->plot_number : '' }}</td>
                    <td>{{ $p->methodLabel() }}</td>
                    <td>@if ($p->teller_path)<a href="{{ route('erp.payments.teller', $p) }}" target="_blank">View</a>@else — @endif</td>
                    <td class="text-end">@naira($p->amount)</td>
                    <td>@include('erp.partials.purchase-status', ['purchase' => $p->purchase])</td>
                </tr>
            @empty
                <tr><td colspan="8" class="text-muted">No transactions found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $payments->links() }}
</div>
@endsection

@extends('erp.pdf.layout')

@section('title', 'Final Letter of Allocation '.$document->document_no)
@section('kind', 'letter of allocation')
@section('reference', 'Document no. '.$document->document_no)

@section('body')
    <p>{{ $document->created_at->format('d F Y') }}</p>
    <p>{{ $client->full_name }}<br>{{ $client->address }}</p>

    <div class="doc-title">Final Letter of Allocation</div>

    <p>Dear {{ $client->full_name }},</p>
    <p>Following the completion of your payment, we are pleased to confirm the allocation of the plot below to you.</p>

    <table class="grid">
        <tr><th>Allottee</th><td>{{ $client->full_name }} ({{ $client->client_no }})</td></tr>
        <tr><th>Estate</th><td>{{ $estate->name }}{{ $estate->address ? ', '.$estate->address : '' }}</td></tr>
        <tr><th>Plot number</th><td><strong>{{ $plot?->plot_number }}</strong></td></tr>
        <tr><th>Plot size</th><td>{{ $plot?->size_sqm ? rtrim(rtrim(number_format($plot->size_sqm, 2), '0'), '.').' sqm' : '—' }}</td></tr>
        <tr><th>Property</th><td>{{ \App\Models\Erp\Purchase::PROPERTY_TYPES[$purchase->property_type] }}</td></tr>
        <tr><th>Date of allocation</th><td>{{ $purchase->allocated_at?->format('d F Y') }}</td></tr>
    </table>

    <h3>Transaction details</h3>
    <table class="grid">
        <tr><th>Total price</th><td>@naira($purchase->total_amount)</td></tr>
        <tr><th>Amount paid</th><td>@naira($totalPaid)</td></tr>
        <tr><th>Number of payments</th><td>{{ $purchase->payments->count() }}</td></tr>
        <tr><th>Final payment date</th><td>{{ $purchase->payments->last()?->payment_date->format('d F Y') }}</td></tr>
    </table>

    <p>Please keep this letter safe. It should be presented with your receipts when collecting further title documents.</p>

    <div class="sign">
        <div class="sign-line">{{ $company['signatory_name'] ?: 'Authorised signatory' }}<br>{{ $company['signatory_title'] }}, for {{ $company['name'] }}</div>
    </div>
@endsection

@extends('erp.pdf.layout')

@section('title', 'Offer Letter '.$document->document_no)
@section('kind', 'offer letter')
@section('reference', 'Document no. '.$document->document_no)

@section('body')
    <p>{{ $document->created_at->format('d F Y') }}</p>
    <p>{{ $client->full_name }}<br>{{ $client->address }}</p>

    <div class="doc-title">Offer Letter</div>
    <p><strong>{{ \App\Models\Erp\Purchase::PROPERTY_TYPES[$purchase->property_type] }} at {{ $estate->name }}{{ $estate->address ? ', '.$estate->address : '' }}</strong></p>

    <p>Dear {{ $client->full_name }},</p>
    <p>We are pleased to offer you the property described below, subject to the terms in this letter.</p>

    <table class="grid">
        <tr><th>Estate</th><td>{{ $estate->name }}</td></tr>
        <tr><th>Plot</th><td>{{ $plot ? 'Plot '.$plot->plot_number.($plot->size_sqm ? ' ('.rtrim(rtrim(number_format($plot->size_sqm, 2), '0'), '.').' sqm)' : '') : 'To be allocated' }}</td></tr>
        <tr><th>Total price</th><td>@naira($purchase->total_amount)</td></tr>
        <tr><th>Payment plan</th><td>{{ $purchase->plan_months === 1 ? 'Outright payment' : $purchase->plan_months.' monthly instalments of about ₦'.number_format($purchase->monthlyInstalment(), 2) }}, starting {{ $purchase->start_date->format('d F Y') }}</td></tr>
        <tr><th>Payment to be completed by</th><td>{{ $purchase->dueDate()->format('d F Y') }}</td></tr>
        <tr><th>Paid so far</th><td>@naira($totalPaid)</td></tr>
    </table>

    <h3>Terms</h3>
    <ol>
        <li>A plot will be allocated to you and a Final Letter of Allocation issued once payment is completed.</li>
        <li>Payments should be made only into the company's official bank account, and every payment is acknowledged with a receipt bearing a verification QR code.</li>
        <li>Where instalments are not paid as scheduled, the company may review this offer in line with its policy.</li>
        <li>This offer is personal to you and may not be transferred without the company's written consent.</li>
    </ol>

    <p>Please sign below to accept this offer.</p>

    <table width="100%" class="sign"><tr>
        <td><div class="sign-line">{{ $company['signatory_name'] ?: 'Authorised signatory' }}<br>{{ $company['signatory_title'] }}, for {{ $company['name'] }}</div></td>
        <td><div class="sign-line">Accepted by {{ $client->full_name }}<br>Date:</div></td>
    </tr></table>
@endsection

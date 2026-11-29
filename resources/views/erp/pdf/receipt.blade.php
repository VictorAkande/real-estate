@extends('erp.pdf.layout')

@section('title', 'Receipt '.$payment->receipt_no)
@section('kind', 'receipt')
@section('reference', 'Receipt no. '.$payment->receipt_no)

@section('body')
    <div class="stamp {{ $completed ? 'ok' : 'pending' }}">
        @if ($completed)
            Payment<br>Completed
        @else
            Pending verification<br><span style="font-size: 9px;">Payment not completed</span>
        @endif
    </div>

    <div class="doc-title">Payment Receipt</div>
    <p class="muted">Receipt no. {{ $payment->receipt_no }} · Issued {{ $payment->created_at->format('d F Y') }}</p>

    <table class="grid">
        <tr><th>Received from</th><td>{{ $client->full_name }} ({{ $client->client_no }})</td></tr>
        <tr><th>Amount received</th><td class="amount">@naira($payment->amount)</td></tr>
        <tr><th>Payment date</th><td>{{ $payment->payment_date->format('d F Y') }}</td></tr>
        <tr><th>Payment method</th><td>{{ $payment->methodLabel() }}{{ $payment->bank_name ? ' · '.$payment->bank_name : '' }}{{ $payment->transaction_ref ? ' · Ref '.$payment->transaction_ref : '' }}</td></tr>
        <tr><th>Being payment for</th><td>{{ \App\Models\Erp\Purchase::PROPERTY_TYPES[$purchase->property_type] }} at {{ $purchase->estate->name }}{{ $purchase->plot ? ', Plot '.$purchase->plot->plot_number : '' }} ({{ $purchase->reference }})</td></tr>
    </table>

    <table class="grid">
        <tr><th>Total price</th><td>@naira($purchase->total_amount)</td></tr>
        <tr><th>Paid up to this receipt</th><td>@naira($paidToDate)</td></tr>
        <tr><th>Total paid to date</th><td>@naira($totalPaid)</td></tr>
        <tr><th>Outstanding balance</th><td><strong>@naira($balance)</strong></td></tr>
        <tr><th>Payment to be completed by</th><td>{{ $purchase->dueDate()->format('d F Y') }}</td></tr>
    </table>

    <div class="sign">
        <div class="sign-line">For {{ $company['name'] }}{{ $payment->recordedBy ? ' · '.$payment->recordedBy->name : '' }}</div>
    </div>
@endsection

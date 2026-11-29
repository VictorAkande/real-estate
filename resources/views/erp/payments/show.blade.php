@extends('erp.layouts.app', ['heading' => 'Receipt '.$payment->receipt_no, 'subheading' => $purchase->client->full_name.' · '.$purchase->estate->name])

@php $me = auth('erp')->user(); @endphp

@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="{{ route('erp.payments.receipt', $payment) }}" target="_blank">View / print receipt</a>
        <a class="btn btn-outline-secondary" href="{{ route('erp.payments.receipt', [$payment, 'download' => 1]) }}">Download PDF</a>
        @if ($me->allows('payments.record'))
            <form method="POST" action="{{ route('erp.payments.email', $payment) }}">
                @csrf
                <button class="btn btn-danger" @disabled(! $purchase->client->email)>Email to client</button>
            </form>
        @endif
    </div>
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-6">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Payment</h2>
            <dl class="row mb-0">
                @foreach ([
                    'Amount' => '₦'.number_format($payment->amount, 2),
                    'Date' => $payment->payment_date->format('d M Y'),
                    'Method' => $payment->methodLabel(),
                    'Bank' => $payment->bank_name,
                    'Reference' => $payment->transaction_ref,
                    'Recorded by' => $payment->recordedBy?->name,
                    'Recorded on' => $payment->created_at->format('d M Y, g:ia'),
                    'Emailed' => $payment->emailed_at?->format('d M Y, g:ia'),
                ] as $label => $value)
                    <dt class="col-5 text-muted fw-normal">{{ $label }}</dt><dd class="col-7">{{ $value ?: '—' }}</dd>
                @endforeach
            </dl>
            @if ($payment->notes)<div class="small mt-2" style="white-space: pre-line;">{{ $payment->notes }}</div>@endif
        </div>
    </div>
    <div class="col-xl-6">
        <div class="erp-card p-4 mb-4">
            <h2 class="h6 fw-bold mb-3">Purchase</h2>
            <p class="mb-1"><a href="{{ route('erp.purchases.show', $purchase) }}">{{ $purchase->reference }}</a> · {{ $purchase->plot ? 'Plot '.$purchase->plot->plot_number : 'Plot not yet allocated' }}</p>
            <p class="mb-2">Paid @naira($purchase->amountPaid()) of @naira($purchase->total_amount) · Balance @naira($purchase->balance())</p>
            @include('erp.partials.purchase-status', ['purchase' => $purchase])
        </div>
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Bank teller / proof of payment</h2>
            @if ($payment->teller_path)
                @if (\Illuminate\Support\Str::endsWith(strtolower($payment->teller_path), '.pdf'))
                    <a class="btn btn-outline-secondary" href="{{ route('erp.payments.teller', $payment) }}" target="_blank">Open PDF</a>
                @else
                    <a href="{{ route('erp.payments.teller', $payment) }}" target="_blank"><img src="{{ route('erp.payments.teller', $payment) }}" alt="Bank teller" class="img-fluid rounded border"></a>
                @endif
            @else
                <p class="text-muted mb-0">No teller uploaded.</p>
            @endif
        </div>
    </div>
</div>
@endsection

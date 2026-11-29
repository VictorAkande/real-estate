@extends('erp.layouts.guest', ['title' => 'Receipt verification - '.config('erp.company.name'), 'width' => '560px'])

@section('content')
    <div class="text-center mb-4">
        <div class="fw-bold fs-5">{{ config('erp.company.name') }}</div>
        <div class="text-muted">Receipt verification</div>
    </div>

    @if ($cancelled)
        <div class="alert alert-secondary text-center fw-semibold">This purchase has been cancelled.</div>
    @elseif ($completed)
        <div class="alert alert-success text-center"><div class="fw-bold fs-5">Verified · Completed</div>Payment for this property has been completed.</div>
    @else
        <div class="alert alert-warning text-center"><div class="fw-bold fs-5">Pending Verification – Payment Not Completed</div>This receipt is genuine, but the property has not been fully paid for.</div>
    @endif

    <dl class="row mb-0">
        @foreach ([
            'Receipt no.' => $payment->receipt_no,
            'Client' => $purchase->client->full_name,
            'Property' => $purchase->estate->name.($purchase->plot ? ', Plot '.$purchase->plot->plot_number : ''),
            'This payment' => '₦'.number_format($payment->amount, 2).' on '.$payment->payment_date->format('d M Y'),
            'Total price' => '₦'.number_format($purchase->total_amount, 2),
            'Amount paid so far' => '₦'.number_format($totalPaid, 2),
            'Outstanding balance' => '₦'.number_format($balance, 2),
            'Payment to be completed by' => $purchase->dueDate()->format('d M Y'),
        ] as $label => $value)
            <dt class="col-6 text-muted fw-normal">{{ $label }}</dt><dd class="col-6">{{ $value }}</dd>
        @endforeach
    </dl>
    <p class="small text-muted mt-3 mb-0">Checked {{ now()->format('d M Y, g:ia') }}. These figures are live from the company's records.</p>
@endsection

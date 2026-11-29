@extends('erp.layouts.guest', ['title' => 'Document verification - '.config('erp.company.name'), 'width' => '560px'])

@section('content')
    <div class="text-center mb-4">
        <div class="fw-bold fs-5">{{ config('erp.company.name') }}</div>
        <div class="text-muted">Document verification</div>
    </div>

    @if ($cancelled)
        <div class="alert alert-danger text-center fw-semibold">This document was issued, but the purchase it relates to has since been cancelled. It is no longer valid.</div>
    @else
        <div class="alert alert-success text-center"><div class="fw-bold fs-5">Verified</div>This {{ $document->typeLabel() }} was issued by {{ config('erp.company.name') }} and exists in its records.</div>
    @endif

    <dl class="row mb-0">
        @foreach ([
            'Document' => $document->typeLabel(),
            'Document no.' => $document->document_no,
            'Issued' => $document->created_at->format('d M Y'),
            'Client' => $purchase->client->full_name,
            'Property' => $purchase->estate->name.($purchase->plot ? ', Plot '.$purchase->plot->plot_number : ''),
            'Total price' => '₦'.number_format($purchase->total_amount, 2),
            'Amount paid' => '₦'.number_format($totalPaid, 2),
            'Outstanding balance' => '₦'.number_format($balance, 2),
        ] as $label => $value)
            <dt class="col-6 text-muted fw-normal">{{ $label }}</dt><dd class="col-6">{{ $value }}</dd>
        @endforeach
    </dl>
@endsection

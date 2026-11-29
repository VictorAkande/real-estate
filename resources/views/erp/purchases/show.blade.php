@extends('erp.layouts.app', ['heading' => $purchase->reference.' · '.$purchase->client->full_name, 'subheading' => $purchase->estate->name.' · '.\App\Models\Erp\Purchase::PROPERTY_TYPES[$purchase->property_type]])

@php
    $paid = $purchase->amountPaid();
    $balance = $purchase->balance();
    $active = $purchase->status !== 'cancelled';
@endphp

@section('actions')
    <div class="d-flex gap-2 flex-wrap">
        <a class="btn btn-outline-secondary" href="{{ route('erp.clients.show', $purchase->client) }}">Client record</a>
        @if ($active && $staff->allows('payments.record') && $balance > 0)
            <a class="btn btn-danger" href="{{ route('erp.payments.create', $purchase) }}">Record payment</a>
        @endif
    </div>
@endsection

@section('content')
<div class="row g-3 mb-4">
    @foreach ([
        ['Total price', '₦'.number_format($purchase->total_amount, 2)],
        ['Paid so far', '₦'.number_format($paid, 2)],
        ['Outstanding balance', '₦'.number_format($balance, 2)],
        ['Plan', $purchase->plan_months.' month'.($purchase->plan_months > 1 ? 's' : '').', due by '.$purchase->dueDate()->format('d M Y')],
    ] as [$label, $value])
        <div class="col-sm-6 col-xl-3"><div class="erp-card erp-stat p-3 h-100"><div class="label">{{ $label }}</div><div class="value fs-5">{{ $value }}</div></div></div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-xl-7 d-flex flex-column gap-4">
        <div class="erp-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">Payments</h2>
                @include('erp.partials.purchase-status', ['purchase' => $purchase])
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Teller</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    @forelse ($purchase->payments as $p)
                        <tr>
                            <td>
                                @if ($staff->allows('payments.view'))
                                    <a href="{{ route('erp.payments.show', $p) }}">{{ $p->receipt_no }}</a>
                                @else
                                    {{ $p->receipt_no }}
                                @endif
                            </td>
                            <td>{{ $p->payment_date->format('d M Y') }}</td>
                            <td>{{ $p->methodLabel() }}</td>
                            <td>
                                @if ($p->teller_path && $staff->allows('payments.view'))
                                    <a href="{{ route('erp.payments.teller', $p) }}" target="_blank">View</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-end">@naira($p->amount)</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No payments yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Instalment schedule</h2>
            <div class="table-responsive" style="max-height: 420px;">
                <table class="table table-sm align-middle">
                    <thead><tr><th>#</th><th>Due date</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($purchase->schedule() as $row)
                        <tr>
                            <td>{{ $row['number'] }}</td>
                            <td>{{ $row['due_date']->format('d M Y') }}</td>
                            <td class="text-end">@naira($row['amount'])</td>
                            <td>
                                @if ($row['covered'])
                                    <span class="badge erp-badge-completed">Paid</span>
                                @elseif ($row['overdue'])
                                    <span class="badge erp-badge-overdue">Overdue</span>
                                @else
                                    <span class="badge erp-badge-pending">Upcoming</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-5 d-flex flex-column gap-4">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Plot allocation</h2>
            @if ($purchase->plot)
                <p class="mb-1">Plot <strong>{{ $purchase->plot->plot_number }}</strong>, {{ $purchase->estate->name }}</p>
                <p class="small text-muted">Allocated {{ $purchase->allocated_at?->format('d M Y') }}{{ $purchase->allocatedBy ? ' by '.$purchase->allocatedBy->name : '' }}</p>
                @if ($staff->allows('plots.allocate'))
                    <form method="POST" action="{{ route('erp.purchases.deallocate', $purchase) }}">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm" onclick="return confirm('Remove this allocation? The plot becomes available again.')">Remove allocation</button>
                    </form>
                @endif
            @elseif (! $active)
                <p class="text-muted mb-0">Cancelled purchases have no plot.</p>
            @elseif ($staff->allows('plots.allocate'))
                @if ($availablePlots->isEmpty())
                    <p class="text-muted mb-0">No available plots in {{ $purchase->estate->name }}. Add plots on the estate page.</p>
                @else
                    <form method="POST" action="{{ route('erp.purchases.allocate', $purchase) }}" class="d-flex gap-2">
                        @csrf
                        <select name="plot_id" class="form-select" required>
                            <option value="">Choose an available plot</option>
                            @foreach ($availablePlots as $plot)
                                <option value="{{ $plot->id }}">Plot {{ $plot->plot_number }}{{ $plot->size_sqm ? ' · '.rtrim(rtrim(number_format($plot->size_sqm, 2), '0'), '.').' sqm' : '' }} · ₦{{ number_format($plot->price) }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-danger">Allocate</button>
                    </form>
                @endif
            @else
                <p class="text-muted mb-0">Not yet allocated.</p>
            @endif
        </div>

        @if ($staff->allows('documents.manage'))
            <div class="erp-card p-4">
                <h2 class="h6 fw-bold mb-3">Documents</h2>
                @if ($active)
                    <div class="d-flex flex-column gap-2 mb-3">
                        @foreach ($documentTypes as $type => $label)
                            @php $blocker = $purchase->documentBlocker($type); @endphp
                            <form method="POST" action="{{ route('erp.documents.store', $purchase) }}" class="d-flex justify-content-between align-items-center gap-2">
                                @csrf
                                <input type="hidden" name="type" value="{{ $type }}">
                                <div>
                                    <div>{{ $label }}</div>
                                    @if ($blocker)<div class="small text-muted">{{ $blocker }}</div>@endif
                                </div>
                                <button class="btn btn-sm {{ $blocker ? 'btn-outline-secondary' : 'btn-outline-danger' }}" @disabled($blocker)>Generate</button>
                            </form>
                        @endforeach
                    </div>
                @endif
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                    @forelse ($purchase->documents as $doc)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $doc->typeLabel() }}</div>
                                <div class="small text-muted">{{ $doc->document_no }} · {{ $doc->created_at->format('d M Y') }}{{ $doc->emailed_at ? ' · emailed '.$doc->emailed_at->format('d M') : '' }}</div>
                            </td>
                            <td class="text-end text-nowrap">
                                <a class="btn btn-sm btn-link p-0 me-2" href="{{ route('erp.documents.show', $doc) }}" target="_blank">View</a>
                                <a class="btn btn-sm btn-link p-0 me-2" href="{{ route('erp.documents.show', [$doc, 'download' => 1]) }}">PDF</a>
                                <form method="POST" action="{{ route('erp.documents.email', $doc) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-link p-0" @disabled(! $purchase->client->email) title="{{ $purchase->client->email ? 'Email to '.$purchase->client->email : 'Client has no email' }}">Email</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="text-muted">No documents generated yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Details</h2>
            <dl class="row small mb-0">
                <dt class="col-5 text-muted fw-normal">Marketer</dt><dd class="col-7">{{ $purchase->marketer?->name ?? '—' }}</dd>
                <dt class="col-5 text-muted fw-normal">Monthly instalment</dt><dd class="col-7">@naira($purchase->monthlyInstalment())</dd>
                <dt class="col-5 text-muted fw-normal">Owed by now (past due dates)</dt><dd class="col-7">@naira($purchase->expectedPaidBy())</dd>
                <dt class="col-5 text-muted fw-normal">Created</dt><dd class="col-7">{{ $purchase->created_at->format('d M Y') }}</dd>
            </dl>
            @if ($purchase->notes)<div class="small mt-2" style="white-space: pre-line;">{{ $purchase->notes }}</div>@endif
            @if ($active && $staff->allows('clients.manage'))
                <form method="POST" action="{{ route('erp.purchases.cancel', $purchase) }}" class="mt-3">
                    @csrf
                    <button class="btn btn-outline-danger btn-sm" onclick="return confirm('Cancel this purchase? Any allocated plot will be released. Payments stay on record.')">Cancel purchase</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

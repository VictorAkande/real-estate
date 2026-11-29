@extends('erp.layouts.app', ['heading' => $staff->isMd() ? "Managing Director's Dashboard" : $staff->roleLabel().' Dashboard', 'subheading' => 'Welcome, '.$staff->name.'.'])

@section('content')
@isset($stats)
    <div class="row g-3 mb-4">
        @foreach ([
            ['Registered properties (estates)', number_format($stats['estates']), $staff->allows('estates.view') ? route('erp.estates.index') : null],
            ['Registered clients', number_format($stats['clients']), $staff->allows('clients.view') ? route('erp.clients.index') : null],
            ['Transactions', number_format($stats['transactions']), $staff->allows('payments.view') ? route('erp.payments.index') : null],
            ['Value of transactions', '₦'.number_format($stats['transactions_value'], 2), null],
            ['This month', number_format($stats['month_transactions']).' · ₦'.number_format($stats['month_value'], 2), null],
            ['Plots: total / available / allocated', number_format($stats['plots']).' / '.number_format($stats['plots_available']).' / '.number_format($stats['plots_allocated']), $staff->allows('estates.view') ? route('erp.plots.index') : null],
        ] as [$label, $value, $link])
            <div class="col-sm-6 col-xl-4">
                <div class="erp-card erp-stat p-3 h-100">
                    <div class="label">{{ $label }}</div>
                    <div class="value">{{ $value }}</div>
                    @if ($link)<a class="small" href="{{ $link }}">View</a>@endif
                </div>
            </div>
        @endforeach
        @isset($defaultersCount)
            <div class="col-sm-6 col-xl-4">
                <div class="erp-card erp-stat p-3 h-100">
                    <div class="label">Payment defaulters</div>
                    <div class="value {{ $defaultersCount ? 'text-danger' : '' }}">{{ number_format($defaultersCount) }}</div>
                    <a class="small" href="{{ route('erp.reports.defaulters') }}">View</a>
                </div>
            </div>
        @endisset
    </div>
@endisset

<div class="row g-4">
    <div class="col-xl-7 d-flex flex-column gap-4">
        @isset($recentPayments)
            <div class="erp-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Recent transactions</h2>
                    <a class="small" href="{{ route('erp.payments.index') }}">All transactions</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Receipt</th><th>Client</th><th>Estate</th><th>Date</th><th class="text-end">Amount</th></tr></thead>
                        <tbody>
                        @forelse ($recentPayments as $p)
                            <tr>
                                <td><a href="{{ route('erp.payments.show', $p) }}">{{ $p->receipt_no }}</a></td>
                                <td>{{ $p->purchase->client->full_name }}</td>
                                <td>{{ $p->purchase->estate->name }}</td>
                                <td>{{ $p->payment_date->format('d M Y') }}</td>
                                <td class="text-end">@naira($p->amount)</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted">No payments recorded yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endisset

        @isset($salesTop)
            <div class="erp-card p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h2 class="h6 fw-bold mb-0">Sales performance</h2>
                    <a class="small" href="{{ route('erp.reports.sales') }}">Full report</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Marketer</th><th class="text-end">Sold</th><th class="text-end">Sales value</th><th class="text-end">Collected</th></tr></thead>
                        <tbody>
                        @forelse ($salesTop as $row)
                            <tr>
                                <td>{{ $row->staff->name }}</td>
                                <td class="text-end">{{ $row->sold }}</td>
                                <td class="text-end">@naira($row->sales_value)</td>
                                <td class="text-end">@naira($row->collected)</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">No sales with a marketer yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endisset

        @if ($comingNext)
            <div class="erp-card p-4">
                <h2 class="h6 fw-bold">Coming in the next phase for your role</h2>
                <ul class="mb-0">
                    @foreach ($comingNext as $item)<li>{{ $item }}</li>@endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="col-xl-5">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Broadcast messages</h2>

            @if ($staff->allows('broadcasts.send'))
                <form method="POST" action="{{ route('erp.broadcasts.store') }}" class="d-grid gap-2 mb-4">
                    @csrf
                    <input class="form-control" name="title" placeholder="Title" maxlength="150" required value="{{ old('title') }}">
                    <textarea class="form-control" name="body" rows="3" placeholder="Message to all staff" required>{{ old('body') }}</textarea>
                    <div><button class="btn btn-danger btn-sm">Send to all staff</button></div>
                </form>
            @endif

            @forelse ($broadcasts as $b)
                <div class="border-start border-3 border-danger ps-3 mb-3">
                    <div class="fw-semibold">{{ $b->title }}</div>
                    <div class="small text-muted mb-1">{{ $b->sender?->name ?? 'Management' }} · {{ $b->created_at->format('d M Y, g:ia') }}</div>
                    <div style="white-space: pre-line;">{{ $b->body }}</div>
                    @if ($staff->allows('broadcasts.send'))
                        <form method="POST" action="{{ route('erp.broadcasts.destroy', $b) }}" class="mt-1">
                            @csrf @method('DELETE')
                            <button class="btn btn-link btn-sm p-0 text-danger" onclick="return confirm('Remove this message for everyone?')">Remove</button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-muted mb-0">No messages yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

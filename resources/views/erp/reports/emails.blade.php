@extends('erp.layouts.app', ['heading' => 'Payment Reporters', 'subheading' => 'Every receipt and document the system has emailed to clients.'])

@php $me = auth('erp')->user(); @endphp

@section('content')
@if ($failedCount)
    <div class="alert alert-warning">{{ $failedCount }} {{ \Illuminate\Support\Str::plural('email', $failedCount) }} failed to send. Check the mail settings, then send again from the receipt or document.</div>
@endif
<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-sm-4">
            <select name="kind" class="form-select">
                <option value="">Receipts and documents</option>
                <option value="receipt" @selected($kind === 'receipt')>Receipts only</option>
                <option value="document" @selected($kind === 'document')>Documents only</option>
            </select>
        </div>
        <div class="col-sm-4">
            <select name="status" class="form-select">
                <option value="">Sent and failed</option>
                <option value="sent" @selected($status === 'sent')>Sent</option>
                <option value="failed" @selected($status === 'failed')>Failed</option>
            </select>
        </div>
        <div class="col-sm-4"><button class="btn btn-outline-secondary w-100">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>When</th><th>Client</th><th>Sent to</th><th>What</th><th>By</th><th>Status</th></tr></thead>
            <tbody>
            @forelse ($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->created_at->timezone(config('erp.timezone'))->format('d M Y, g:ia') }}</td>
                    <td>@if ($log->client && $me->allows('clients.view'))<a href="{{ route('erp.clients.show', $log->client) }}">{{ $log->client->full_name }}</a>@else{{ $log->client?->full_name ?? '—' }}@endif</td>
                    <td>{{ $log->recipient }}</td>
                    <td>
                        @if ($log->payment && $me->allows('payments.view'))
                            <a href="{{ route('erp.payments.show', $log->payment) }}">Receipt {{ $log->payment->receipt_no }}</a>
                        @elseif ($log->document && $me->allows('documents.manage'))
                            <a href="{{ route('erp.documents.show', $log->document) }}" target="_blank">{{ $log->document->typeLabel() }} {{ $log->document->document_no }}</a>
                        @else
                            {{ $log->subject }}
                        @endif
                    </td>
                    <td>{{ $log->sender?->name }}</td>
                    <td>
                        @if ($log->status === 'sent')
                            <span class="badge erp-badge-completed">Sent</span>
                        @else
                            <span class="badge erp-badge-overdue" title="{{ $log->error }}">Failed</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">No emails sent yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection

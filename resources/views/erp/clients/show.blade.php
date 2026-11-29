@extends('erp.layouts.app', ['heading' => $client->full_name, 'subheading' => 'Client '.$client->client_no])

@php $me = auth('erp')->user(); @endphp

@section('actions')
    @if ($me->allows('clients.manage'))
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('erp.clients.edit', $client) }}">Edit details</a>
            <a class="btn btn-danger" href="{{ route('erp.purchases.create', $client) }}">Add property purchase</a>
        </div>
    @endif
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-4">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Client information</h2>
            <dl class="row mb-0 small">
                @foreach ([
                    'Client no.' => $client->client_no,
                    'Email' => $client->email,
                    'Phone' => $client->phone,
                    'Address' => $client->address,
                    'Occupation' => $client->occupation,
                    'Next of kin' => trim($client->next_of_kin_name.' '.$client->next_of_kin_phone),
                    'Registered' => $client->created_at->format('d M Y'),
                ] as $label => $value)
                    <dt class="col-5 text-muted fw-normal">{{ $label }}</dt><dd class="col-7">{{ $value ?: '—' }}</dd>
                @endforeach
            </dl>
            @if ($client->notes)
                <div class="mt-2 small" style="white-space: pre-line;">{{ $client->notes }}</div>
            @endif
        </div>
    </div>
    <div class="col-xl-8">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Properties and payments</h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Reference</th><th>Estate / plot</th><th class="text-end">Price</th><th class="text-end">Paid</th><th class="text-end">Balance</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse ($purchases as $purchase)
                        <tr>
                            <td><a class="fw-semibold" href="{{ route('erp.purchases.show', $purchase) }}">{{ $purchase->reference }}</a></td>
                            <td>{{ $purchase->estate->name }} · {{ $purchase->plot ? 'Plot '.$purchase->plot->plot_number : 'Not yet allocated' }}</td>
                            <td class="text-end">@naira($purchase->total_amount)</td>
                            <td class="text-end">@naira($purchase->amountPaid())</td>
                            <td class="text-end">@naira($purchase->balance())</td>
                            <td>@include('erp.partials.purchase-status', ['purchase' => $purchase])</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">No purchases yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

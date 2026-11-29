@extends('erp.layouts.app', ['heading' => 'Payment Defaulters', 'subheading' => 'Clients who have paid less than their instalment plan requires by today.'])

@section('content')
<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-sm-5">
            <select name="estate_id" class="form-select" onchange="this.form.submit()">
                <option value="">All estates</option>
                @foreach ($estates as $e)
                    <option value="{{ $e->id }}" @selected($estateId === $e->id)>{{ $e->name }}</option>
                @endforeach
            </select>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Client</th><th>Phone</th><th>Estate / plot</th><th class="text-end">Owed by now (past due dates)</th><th class="text-end">Paid</th><th class="text-end">Behind by</th><th>Plan ends</th></tr></thead>
            <tbody>
            @forelse ($defaulters as $p)
                <tr>
                    <td><a class="fw-semibold" href="{{ route('erp.purchases.show', $p) }}">{{ $p->client->full_name }}</a></td>
                    <td>{{ $p->client->phone }}</td>
                    <td>{{ $p->estate->name }}{{ $p->plot ? ' · Plot '.$p->plot->plot_number : '' }}</td>
                    <td class="text-end">@naira($p->expectedPaidBy())</td>
                    <td class="text-end">@naira($p->amountPaid())</td>
                    <td class="text-end text-danger fw-semibold">@naira($p->arrears())</td>
                    <td>{{ $p->dueDate()->format('d M Y') }}{{ $p->dueDate()->isPast() ? ' (passed)' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No defaulters. Everyone is up to date.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($defaulters->isNotEmpty())
        <p class="small text-muted mb-0">{{ $defaulters->count() }} defaulting purchases, owing @naira($defaulters->sum(fn ($p) => $p->arrears())) in arrears.</p>
    @endif
</div>
@endsection

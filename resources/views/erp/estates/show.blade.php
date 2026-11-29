@extends('erp.layouts.app', ['heading' => $estate->name, 'subheading' => $estate->address])

@php $canManage = auth('erp')->user()->allows('estates.manage'); @endphp

@section('actions')
    @if ($canManage)
        <div class="d-flex gap-2">
            <a class="btn btn-outline-secondary" href="{{ route('erp.estates.edit', $estate) }}">Edit estate</a>
            <form method="POST" action="{{ route('erp.estates.destroy', $estate) }}">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger" onclick="return confirm('Delete this estate and all its plots?')">Delete</button>
            </form>
        </div>
    @endif
@endsection

@section('content')
<div class="row g-3 mb-4">
    @foreach ([['Clients registered', $estate->clients_count], ['Plots', $estate->plots_count], ['Allocated plots', $estate->allocated_plots_count], ['Available plots', $estate->available_plots_count]] as [$label, $value])
        <div class="col-6 col-xl-3"><div class="erp-card erp-stat p-3"><div class="label">{{ $label }}</div><div class="value">{{ number_format($value) }}</div></div></div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Plots</h2>

            @if ($canManage)
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('erp.plots.store', $estate) }}" class="border rounded p-3">
                            @csrf
                            <div class="small fw-semibold mb-2">Add one plot</div>
                            <div class="d-flex gap-2 flex-wrap">
                                <input class="form-control form-control-sm" style="max-width: 110px" name="plot_number" placeholder="Plot no." required>
                                <input class="form-control form-control-sm" style="max-width: 110px" name="size_sqm" type="number" step="0.01" placeholder="Size sqm">
                                <input class="form-control form-control-sm" style="max-width: 140px" name="price" type="number" step="0.01" placeholder="Price ₦">
                                <button class="btn btn-sm btn-danger">Add</button>
                            </div>
                            <div class="form-text">Blank size and price use the estate defaults.</div>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <form method="POST" action="{{ route('erp.plots.bulk', $estate) }}" class="border rounded p-3">
                            @csrf
                            <div class="small fw-semibold mb-2">Add a numbered run</div>
                            <div class="d-flex gap-2 flex-wrap align-items-center">
                                <input class="form-control form-control-sm" style="max-width: 80px" name="prefix" placeholder="Prefix">
                                <input class="form-control form-control-sm" style="max-width: 80px" name="from" type="number" min="1" placeholder="From" required>
                                <input class="form-control form-control-sm" style="max-width: 80px" name="to" type="number" min="1" placeholder="To" required>
                                <button class="btn btn-sm btn-danger">Add</button>
                            </div>
                            <div class="form-text">e.g. prefix A, 1 to 40 makes A1 to A40.</div>
                        </form>
                    </div>
                </div>
            @endif

            <div class="table-responsive" style="max-height: 640px;">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Plot</th><th>Size (sqm)</th><th class="text-end">Price</th><th>Allocated to</th>@if ($canManage)<th></th>@endif</tr></thead>
                    <tbody>
                    @forelse ($plots as $plot)
                        <tr>
                            <td class="fw-semibold">{{ $plot->plot_number }}</td>
                            <td>{{ $plot->size_sqm ? rtrim(rtrim(number_format($plot->size_sqm, 2), '0'), '.') : '' }}</td>
                            <td class="text-end">@naira($plot->price)</td>
                            <td>
                                @if ($plot->purchase)
                                    <a href="{{ route('erp.purchases.show', $plot->purchase) }}">{{ $plot->purchase->client->full_name }}</a>
                                @else
                                    <span class="badge erp-badge-completed">Available</span>
                                @endif
                            </td>
                            @if ($canManage)
                                <td class="text-end">
                                    @unless ($plot->purchase)
                                        <form method="POST" action="{{ route('erp.plots.destroy', $plot) }}" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-link btn-sm text-danger p-0" onclick="return confirm('Delete plot {{ $plot->plot_number }}?')">Delete</button>
                                        </form>
                                    @endunless
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No plots yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Clients in this estate</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Client</th><th>Plot</th><th class="text-end">Paid</th><th class="text-end">Balance</th></tr></thead>
                    <tbody>
                    @forelse ($clients as $purchase)
                        <tr>
                            <td><a href="{{ route('erp.purchases.show', $purchase) }}">{{ $purchase->client->full_name }}</a></td>
                            <td>{{ $purchase->plot?->plot_number ?? '—' }}</td>
                            <td class="text-end">@naira($purchase->amountPaid())</td>
                            <td class="text-end">@naira($purchase->balance())</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-muted">No clients yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

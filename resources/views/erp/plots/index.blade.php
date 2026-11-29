@extends('erp.layouts.app', ['heading' => 'List of Plots & Allocation', 'subheading' => 'All plots across all estates and who each is allocated to.'])

@section('content')
<div class="row g-3 mb-4">
    @foreach ([['Registered plots', $totals['total']], ['Available plots', $totals['available']], ['Allocated plots', $totals['allocated']]] as [$label, $value])
        <div class="col-md-4"><div class="erp-card erp-stat p-3"><div class="label">{{ $label }}{{ $estateId ? ' (this estate)' : ' (all estates)' }}</div><div class="value">{{ number_format($value) }}</div></div></div>
    @endforeach
</div>

<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-sm-5">
            <select name="estate_id" class="form-select">
                <option value="">All estates</option>
                @foreach ($estates as $e)
                    <option value="{{ $e->id }}" @selected($estateId === $e->id)>{{ $e->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-4">
            <select name="status" class="form-select">
                <option value="">Available and allocated</option>
                <option value="available" @selected($status === 'available')>Available only</option>
                <option value="allocated" @selected($status === 'allocated')>Allocated only</option>
            </select>
        </div>
        <div class="col-sm-3"><button class="btn btn-outline-secondary w-100">Filter</button></div>
    </form>

    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Estate</th><th>Plot</th><th>Size (sqm)</th><th class="text-end">Price</th><th>Allocated to</th><th>Allocated on</th></tr></thead>
            <tbody>
            @forelse ($plots as $plot)
                <tr>
                    <td><a href="{{ route('erp.estates.show', $plot->estate) }}">{{ $plot->estate->name }}</a></td>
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
                    <td>{{ $plot->purchase?->allocated_at?->format('d M Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-muted">No plots match.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $plots->links() }}
</div>
@endsection

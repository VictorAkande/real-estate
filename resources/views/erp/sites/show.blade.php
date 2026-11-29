@extends('erp.layouts.app', ['heading' => $site->name, 'subheading' => collect([$site->location, $site->estate?->name, 'Supervisor: '.($site->supervisor?->name ?? 'not assigned')])->filter()->implode(' · ')])

@php $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.'); @endphp

@section('actions')
    @if (auth('erp')->user()->allows('stock.manage'))
        <a class="btn btn-outline-secondary" href="{{ route('erp.sites.edit', $site) }}">Edit site</a>
    @endif
@endsection

@section('content')
<div class="row g-4">
    <div class="col-xl-7 d-flex flex-column gap-4">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Stock on hand</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Material</th><th class="text-end">Received</th><th class="text-end">Issued</th><th class="text-end">On hand</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($levels as $l)
                        <tr>
                            <td><a href="{{ route('erp.sites.show', [$site, 'material_id' => $l->material->id]) }}">{{ $l->material->name }}</a></td>
                            <td class="text-end">{{ $fmt($l->received) }}</td>
                            <td class="text-end">{{ $fmt($l->issued) }}</td>
                            <td class="text-end fw-semibold">{{ $fmt($l->on_hand) }} {{ $l->material->unit }}</td>
                            <td>@if ($l->low)<span class="badge erp-badge-overdue">Low</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No materials recorded at this site yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="erp-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0">History{{ $materialId ? ' · '.$materials->firstWhere('id', $materialId)?->name : '' }}</h2>
                @if ($materialId)<a class="small" href="{{ route('erp.sites.show', $site) }}">Show all materials</a>@endif
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Date</th><th>Material</th><th></th><th class="text-end">Qty</th><th>From / to</th><th>Purpose / ref.</th><th>By</th></tr></thead>
                    <tbody>
                    @forelse ($movements as $m)
                        <tr>
                            <td>{{ $m->movement_date->format('d M Y') }}</td>
                            <td>{{ $m->material->name }}</td>
                            <td>@if ($m->type === 'received')<span class="badge erp-badge-completed">In</span>@else<span class="badge erp-badge-pending">Out</span>@endif</td>
                            <td class="text-end">{{ $fmt($m->quantity) }} {{ $m->material->unit }}</td>
                            <td>{{ $m->party }}</td>
                            <td>{{ collect([$m->purpose, $m->reference])->filter()->implode(' · ') }}</td>
                            <td>{{ $m->recordedBy?->name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">Nothing recorded yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $movements->links() }}
        </div>
    </div>

    <div class="col-xl-5">
        @if ($canRecord)
            <div class="erp-card p-4">
                <h2 class="h6 fw-bold mb-3">Record materials</h2>
                @if ($materials->isEmpty())
                    <p class="text-muted mb-0">Add materials to the <a href="{{ route('erp.materials.index') }}">materials list</a> first.</p>
                @else
                    <form method="POST" action="{{ route('erp.sites.movements.store', $site) }}" class="row g-3">
                        @csrf
                        <div class="col-12">
                            <div class="btn-group w-100" role="group">
                                <input type="radio" class="btn-check" name="type" id="t-in" value="received" @checked(old('type', 'received') === 'received')>
                                <label class="btn btn-outline-success" for="t-in">Received at site</label>
                                <input type="radio" class="btn-check" name="type" id="t-out" value="issued" @checked(old('type') === 'issued')>
                                <label class="btn btn-outline-warning" for="t-out">Issued for use</label>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <label class="form-label" for="material_id">Material</label>
                            <select class="form-select" id="material_id" name="material_id" required>
                                @foreach ($materials as $mat)<option value="{{ $mat->id }}" @selected(old('material_id') == $mat->id)>{{ $mat->name }} ({{ $mat->unit }})</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="quantity">Quantity</label>
                            <input class="form-control" type="number" step="0.01" min="0.01" id="quantity" name="quantity" value="{{ old('quantity') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="movement_date">Date</label>
                            <input class="form-control" type="date" id="movement_date" name="movement_date" max="{{ now()->toDateString() }}" value="{{ old('movement_date', now(config('erp.timezone'))->toDateString()) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="reference">Waybill / requisition no.</label>
                            <input class="form-control" id="reference" name="reference" value="{{ old('reference') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="party">Supplier (received) or person / team (issued)</label>
                            <input class="form-control" id="party" name="party" value="{{ old('party') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="purpose">Used for (required when issuing)</label>
                            <input class="form-control" id="purpose" name="purpose" value="{{ old('purpose') }}" placeholder="e.g. Block 3 foundation">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                        </div>
                        <div class="col-12"><button class="btn btn-danger">Save entry</button></div>
                    </form>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection

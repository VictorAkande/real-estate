@extends('erp.layouts.app', ['heading' => 'Materials', 'subheading' => 'The list of construction materials tracked across sites.'])

@php $canEdit = auth('erp')->user()->allows('stock.manage'); @endphp

@section('content')
<div class="row g-4">
    <div class="col-xl-8">
        <div class="erp-card p-4">
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Material</th><th>Unit</th><th>Low-stock level</th><th class="text-end">Entries</th>@if ($canEdit)<th></th>@endif</tr></thead>
                    <tbody>
                    @forelse ($materials as $m)
                        <tr>
                            @if ($canEdit)
                                <td><input form="mat-{{ $m->id }}" class="form-control form-control-sm" name="name" value="{{ $m->name }}" required></td>
                                <td><input form="mat-{{ $m->id }}" class="form-control form-control-sm" name="unit" value="{{ $m->unit }}" required style="max-width: 110px"></td>
                                <td><input form="mat-{{ $m->id }}" class="form-control form-control-sm" type="number" step="0.01" min="0" name="reorder_level" value="{{ $m->reorder_level !== null ? rtrim(rtrim($m->reorder_level, '0'), '.') : '' }}" style="max-width: 120px"></td>
                                <td class="text-end">{{ $m->movements_count }}</td>
                                <td class="text-end">
                                    <form id="mat-{{ $m->id }}" method="POST" action="{{ route('erp.materials.update', $m) }}">
                                        @csrf @method('PUT')
                                        <button class="btn btn-sm btn-outline-secondary">Save</button>
                                    </form>
                                </td>
                            @else
                                <td>{{ $m->name }}</td><td>{{ $m->unit }}</td><td>{{ $m->reorder_level !== null ? rtrim(rtrim($m->reorder_level, '0'), '.') : '—' }}</td><td class="text-end">{{ $m->movements_count }}</td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">No materials yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Add material</h2>
            <form method="POST" action="{{ route('erp.materials.store') }}" class="d-grid gap-2">
                @csrf
                <input class="form-control" name="name" placeholder="e.g. Cement (Dangote 50kg)" required value="{{ old('name') }}">
                <input class="form-control" name="unit" placeholder="Unit, e.g. bags, tonnes, pieces" required value="{{ old('unit') }}">
                <input class="form-control" type="number" step="0.01" min="0" name="reorder_level" placeholder="Warn when on hand is at or below (optional)" value="{{ old('reorder_level') }}">
                <button class="btn btn-danger">Add</button>
            </form>
        </div>
    </div>
</div>
@endsection

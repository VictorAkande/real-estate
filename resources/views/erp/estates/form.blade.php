@extends('erp.layouts.app', ['heading' => $estate->exists ? 'Edit '.$estate->name : 'Add estate'])

@section('content')
<div class="erp-card p-4" style="max-width: 820px;">
    <form method="POST" action="{{ $estate->exists ? route('erp.estates.update', $estate) : route('erp.estates.store') }}" class="row g-3">
        @csrf
        @if ($estate->exists) @method('PUT') @endif
        <div class="col-md-8">
            <label class="form-label" for="name">Estate name</label>
            <input class="form-control" id="name" name="name" value="{{ old('name', $estate->name) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                <option value="active" @selected(old('status', $estate->status) === 'active')>Active (selling)</option>
                <option value="inactive" @selected(old('status', $estate->status) === 'inactive')>Inactive</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="address">Address / location</label>
            <input class="form-control" id="address" name="address" value="{{ old('address', $estate->address) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="default_plot_price">Default price per plot (₦)</label>
            <input class="form-control" type="number" step="0.01" min="0" id="default_plot_price" name="default_plot_price" value="{{ old('default_plot_price', $estate->default_plot_price ?? 0) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="default_plot_size_sqm">Default plot size (sqm)</label>
            <input class="form-control" type="number" step="0.01" min="0" id="default_plot_size_sqm" name="default_plot_size_sqm" value="{{ old('default_plot_size_sqm', $estate->default_plot_size_sqm) }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="4">{{ old('description', $estate->description) }}</textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-danger">Save</button>
            <a class="btn btn-outline-secondary" href="{{ $estate->exists ? route('erp.estates.show', $estate) : route('erp.estates.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection

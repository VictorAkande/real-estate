@extends('erp.layouts.app', ['heading' => 'New property purchase', 'subheading' => 'For '.$client->full_name.' ('.$client->client_no.')'])

@section('content')
<div class="erp-card p-4" style="max-width: 860px;">
    <form method="POST" action="{{ route('erp.purchases.store', $client) }}" class="row g-3">
        @csrf
        <div class="col-md-6">
            <label class="form-label" for="estate_id">Estate</label>
            <select class="form-select" id="estate_id" name="estate_id" required>
                <option value="">Choose estate</option>
                @foreach ($estates as $e)
                    <option value="{{ $e->id }}" data-price="{{ $e->default_plot_price }}" @selected(old('estate_id') == $e->id)>{{ $e->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="property_type">What is being bought</label>
            <select class="form-select" id="property_type" name="property_type" required>
                @foreach (\App\Models\Erp\Purchase::PROPERTY_TYPES as $key => $label)
                    <option value="{{ $key }}" @selected(old('property_type', 'land') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="form-text">Land only gets a Land Agreement; land with a building gets a Deed of Assignment.</div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="total_amount">Total price (₦)</label>
            <input class="form-control" type="number" step="0.01" min="1" id="total_amount" name="total_amount" value="{{ old('total_amount') }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="plan_months">Payment plan (months)</label>
            <input class="form-control" type="number" min="1" max="120" id="plan_months" name="plan_months" value="{{ old('plan_months', 1) }}" required>
            <div class="form-text">1 means outright payment.</div>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="start_date">First payment due</label>
            <input class="form-control" type="date" id="start_date" name="start_date" value="{{ old('start_date', now()->toDateString()) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="marketer_id">Marketer (for sales performance)</label>
            <select class="form-select" id="marketer_id" name="marketer_id">
                <option value="">None</option>
                @foreach ($marketers as $m)
                    <option value="{{ $m->id }}" @selected(old('marketer_id') == $m->id)>{{ $m->name }} ({{ $m->roleLabel() }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="notes">Notes</label>
            <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-danger">Create purchase</button>
            <a class="btn btn-outline-secondary" href="{{ route('erp.clients.show', $client) }}">Cancel</a>
        </div>
    </form>
</div>
<script>
    document.getElementById('estate_id').addEventListener('change', function () {
        const price = this.selectedOptions[0]?.dataset.price;
        const total = document.getElementById('total_amount');
        if (price && Number(price) > 0 && !total.value) total.value = price;
    });
</script>
@endsection

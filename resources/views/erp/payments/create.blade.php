@extends('erp.layouts.app', ['heading' => 'Record payment', 'subheading' => $purchase->client->full_name.' · '.$purchase->reference.' · '.$purchase->estate->name])

@section('content')
<div class="erp-card p-4" style="max-width: 860px;">
    <div class="alert alert-light border mb-4">
        Total <strong>@naira($purchase->total_amount)</strong> · Paid <strong>@naira($purchase->amountPaid())</strong> · Outstanding <strong>@naira($purchase->balance())</strong>
    </div>
    <form method="POST" action="{{ route('erp.payments.store', $purchase) }}" enctype="multipart/form-data" class="row g-3">
        @csrf
        <div class="col-md-4">
            <label class="form-label" for="amount">Amount (₦)</label>
            <input class="form-control" type="number" step="0.01" min="1" max="{{ $purchase->balance() }}" id="amount" name="amount" value="{{ old('amount') }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="payment_date">Payment date</label>
            <input class="form-control" type="date" id="payment_date" name="payment_date" max="{{ now()->toDateString() }}" value="{{ old('payment_date', now()->toDateString()) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="method">Method</label>
            <select class="form-select" id="method" name="method" required>
                @foreach ($methods as $key => $label)
                    <option value="{{ $key }}" @selected(old('method') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="bank_name">Bank</label>
            <input class="form-control" id="bank_name" name="bank_name" value="{{ old('bank_name') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="transaction_ref">Teller / transaction reference</label>
            <input class="form-control" id="transaction_ref" name="transaction_ref" value="{{ old('transaction_ref') }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="teller">Bank teller or proof of payment (photo or PDF, up to 8 MB)</label>
            <input class="form-control" type="file" id="teller" name="teller" accept=".jpg,.jpeg,.png,.webp,.pdf">
        </div>
        <div class="col-12">
            <label class="form-label" for="notes">Notes</label>
            <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
        </div>
        <div class="col-12">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="email_receipt" name="email_receipt" value="1" @checked(old('email_receipt', (bool) $purchase->client->email)) @disabled(! $purchase->client->email)>
                <label class="form-check-label" for="email_receipt">
                    Email the receipt to the client{{ $purchase->client->email ? ' ('.$purchase->client->email.')' : ' (no email on file)' }}
                </label>
            </div>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-danger">Record payment and generate receipt</button>
            <a class="btn btn-outline-secondary" href="{{ route('erp.purchases.show', $purchase) }}">Cancel</a>
        </div>
    </form>
</div>
@endsection

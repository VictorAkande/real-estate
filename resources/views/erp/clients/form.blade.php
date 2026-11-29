@extends('erp.layouts.app', ['heading' => $client->exists ? 'Edit '.$client->full_name : 'Add client'])

@section('content')
<div class="erp-card p-4" style="max-width: 860px;">
    <form method="POST" action="{{ $client->exists ? route('erp.clients.update', $client) : route('erp.clients.store') }}" class="row g-3">
        @csrf
        @if ($client->exists) @method('PUT') @endif
        @foreach ([
            ['full_name', 'Full name', 'col-md-6', true],
            ['email', 'Email (for receipts and documents)', 'col-md-6', false],
            ['phone', 'Phone', 'col-md-6', false],
            ['occupation', 'Occupation', 'col-md-6', false],
            ['address', 'Address', 'col-12', false],
            ['next_of_kin_name', 'Next of kin', 'col-md-6', false],
            ['next_of_kin_phone', 'Next of kin phone', 'col-md-6', false],
        ] as [$field, $label, $col, $required])
            <div class="{{ $col }}">
                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                <input class="form-control" id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : 'text' }}" value="{{ old($field, $client->{$field}) }}" @required($required)>
            </div>
        @endforeach
        <div class="col-12">
            <label class="form-label" for="notes">Notes</label>
            <textarea class="form-control" id="notes" name="notes" rows="3">{{ old('notes', $client->notes) }}</textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-danger">Save</button>
            <a class="btn btn-outline-secondary" href="{{ $client->exists ? route('erp.clients.show', $client) : route('erp.clients.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection

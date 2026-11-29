@extends('erp.layouts.app', ['heading' => 'Issue query'])

@section('content')
<div class="erp-card p-4" style="max-width: 820px;">
    <form method="POST" action="{{ route('erp.queries.store') }}" class="row g-3">
        @csrf
        <div class="col-md-7">
            <label class="form-label" for="staff_id">Staff member</label>
            <select class="form-select" id="staff_id" name="staff_id" required>
                <option value="">Choose</option>
                @foreach ($staff as $s)<option value="{{ $s->id }}" @selected(old('staff_id', $selected) == $s->id)>{{ $s->name }} ({{ $s->roleLabel() }})</option>@endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label" for="respond_by">Respond by</label>
            <input class="form-control" type="date" id="respond_by" name="respond_by" min="{{ now()->toDateString() }}" value="{{ old('respond_by', now()->addDays(2)->toDateString()) }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="subject">Subject</label>
            <input class="form-control" id="subject" name="subject" value="{{ old('subject') }}" required placeholder="e.g. Absence without permission on 25 November">
        </div>
        <div class="col-12">
            <label class="form-label" for="body">Query</label>
            <textarea class="form-control" id="body" name="body" rows="7" required>{{ old('body') }}</textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-danger">Issue query</button>
            <a class="btn btn-outline-secondary" href="{{ route('erp.queries.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection

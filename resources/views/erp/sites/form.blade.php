@extends('erp.layouts.app', ['heading' => $site->exists ? 'Edit '.$site->name : 'Add construction site'])

@section('content')
<div class="erp-card p-4" style="max-width: 760px;">
    <form method="POST" action="{{ $site->exists ? route('erp.sites.update', $site) : route('erp.sites.store') }}" class="row g-3">
        @csrf
        @if ($site->exists) @method('PUT') @endif
        <div class="col-md-8">
            <label class="form-label" for="name">Site name</label>
            <input class="form-control" id="name" name="name" value="{{ old('name', $site->name) }}" required placeholder="e.g. Sally's Court Phase 1 duplexes">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
                @foreach (['active' => 'Active', 'paused' => 'Paused', 'completed' => 'Completed'] as $k => $l)
                    <option value="{{ $k }}" @selected(old('status', $site->status) === $k)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="location">Location</label>
            <input class="form-control" id="location" name="location" value="{{ old('location', $site->location) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="estate_id">Estate (optional)</label>
            <select class="form-select" id="estate_id" name="estate_id">
                <option value="">None</option>
                @foreach ($estates as $e)<option value="{{ $e->id }}" @selected(old('estate_id', $site->estate_id) == $e->id)>{{ $e->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="supervisor_id">Site supervisor</label>
            <select class="form-select" id="supervisor_id" name="supervisor_id">
                <option value="">Not assigned</option>
                @foreach ($supervisors as $s)<option value="{{ $s->id }}" @selected(old('supervisor_id', $site->supervisor_id) == $s->id)>{{ $s->name }} ({{ $s->roleLabel() }})</option>@endforeach
            </select>
            <div class="form-text">The supervisor records materials received and issued here.</div>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-danger">Save</button>
            <a class="btn btn-outline-secondary" href="{{ $site->exists ? route('erp.sites.show', $site) : route('erp.sites.index') }}">Cancel</a>
        </div>
    </form>
</div>
@endsection

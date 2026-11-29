@extends('erp.layouts.app', ['heading' => $member->exists ? 'Edit staff account' : 'Add staff account'])

@section('content')
<div class="erp-card p-4" style="max-width: 720px;">
    <form method="POST" action="{{ $member->exists ? route('erp.staff.update', $member) : route('erp.staff.store') }}" class="row g-3">
        @csrf
        @if ($member->exists) @method('PUT') @endif
        <div class="col-md-6">
            <label class="form-label" for="name">Full name</label>
            <input class="form-control" id="name" name="name" value="{{ old('name', $member->name) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="email">Email (used to sign in)</label>
            <input class="form-control" type="email" id="email" name="email" value="{{ old('email', $member->email) }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone">Phone</label>
            <input class="form-control" id="phone" name="phone" value="{{ old('phone', $member->phone) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="role">Role / entry point</label>
            <select class="form-select" id="role" name="role" required @disabled($member->is(auth('erp')->user()))>
                @foreach ($roles as $key => $label)
                    <option value="{{ $key }}" @selected(old('role', $member->role) === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($member->is(auth('erp')->user()))
                <input type="hidden" name="role" value="{{ $member->role }}">
                <div class="form-text">You can't change your own role.</div>
            @endif
        </div>
        <div class="col-md-6">
            <label class="form-label" for="password">{{ $member->exists ? 'New password (leave blank to keep)' : 'Password' }}</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" @required(! $member->exists)>
            <div class="form-text">At least 8 characters. Share it privately; they can change it after signing in.</div>
        </div>
        <div class="col-md-6 d-flex align-items-end">
            <div class="form-check">
                <input type="hidden" name="is_active" value="0">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $member->is_active)) @disabled($member->is(auth('erp')->user()))>
                <label class="form-check-label" for="is_active">Account active (can sign in)</label>
            </div>
        </div>
        <div class="col-12"><hr><h2 class="h6 fw-bold">HR record</h2></div>
        @foreach ([
            ['job_title', 'Job title', 'text'],
            ['department', 'Department', 'text'],
            ['date_employed', 'Date employed', 'date'],
            ['address', 'Home address', 'text'],
            ['next_of_kin_name', 'Next of kin', 'text'],
            ['next_of_kin_phone', 'Next of kin phone', 'text'],
        ] as [$field, $label, $type])
            <div class="col-md-6">
                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                <input class="form-control" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $member->{$field} instanceof \Carbon\CarbonInterface ? $member->{$field}->toDateString() : $member->{$field}) }}">
            </div>
        @endforeach

        <div class="col-12 erp-driver-fields"><hr><h2 class="h6 fw-bold">Driver details</h2><div class="form-text">For company drivers.</div></div>
        @foreach ([
            ['license_number', "Driver's licence number", 'text'],
            ['license_expiry', 'Licence expiry', 'date'],
            ['vehicle', 'Vehicle assigned (make and plate)', 'text'],
        ] as [$field, $label, $type])
            <div class="col-md-4 erp-driver-fields">
                <label class="form-label" for="{{ $field }}">{{ $label }}</label>
                <input class="form-control" type="{{ $type }}" id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $member->{$field} instanceof \Carbon\CarbonInterface ? $member->{$field}->toDateString() : $member->{$field}) }}">
            </div>
        @endforeach

        <div class="col-12 d-flex gap-2">
            <button class="btn btn-danger">Save</button>
            <a class="btn btn-outline-secondary" href="{{ route('erp.staff.index') }}">Cancel</a>
        </div>
    </form>
</div>
<script>
    (function () {
        const role = document.getElementById('role');
        const toggle = () => document.querySelectorAll('.erp-driver-fields').forEach(el => el.style.display = role.value === 'driver' ? '' : 'none');
        role.addEventListener('change', toggle);
        toggle();
    })();
</script>
@endsection

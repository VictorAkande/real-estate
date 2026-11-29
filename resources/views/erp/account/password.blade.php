@extends('erp.layouts.app', ['heading' => 'Change password'])

@section('content')
<div class="erp-card p-4" style="max-width: 520px;">
    <form method="POST" action="{{ route('erp.account.password.update') }}" class="d-grid gap-3">
        @csrf
        @method('PUT')
        <div>
            <label class="form-label" for="current_password">Current password</label>
            <input class="form-control" type="password" id="current_password" name="current_password" required autocomplete="current-password">
        </div>
        <div>
            <label class="form-label" for="password">New password</label>
            <input class="form-control" type="password" id="password" name="password" required autocomplete="new-password">
            <div class="form-text">At least 8 characters.</div>
        </div>
        <div>
            <label class="form-label" for="password_confirmation">Confirm new password</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
        <div><button class="btn btn-danger">Save password</button></div>
    </form>
</div>
@endsection

@extends('erp.layouts.app', ['heading' => $mustChange ? 'Set your own password' : 'Change password'])

@section('content')
<div class="erp-card p-4" style="max-width: 520px;">
    @if ($mustChange)
        <div class="alert alert-warning">
            You're signed in with a password that was given to you. Please choose your own password to continue.
        </div>
    @endif
    <form method="POST" action="{{ route('erp.account.password.update') }}" class="d-grid gap-3">
        @csrf
        @method('PUT')
        <div>
            <label class="form-label" for="current_password">{{ $mustChange ? 'Password you signed in with' : 'Current password' }}</label>
            <input class="form-control @error('current_password') is-invalid @enderror" type="password" id="current_password" name="current_password" required autocomplete="current-password">
            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="form-label" for="password">New password</label>
            <input class="form-control @error('password') is-invalid @enderror" type="password" id="password" name="password" required autocomplete="new-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div class="form-text">At least 8 characters.</div>
        </div>
        <div>
            <label class="form-label" for="password_confirmation">Confirm new password</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
        <div><button class="btn btn-danger">Save password</button></div>
    </form>
    @if ($mustChange)
        <form method="POST" action="{{ route('erp.logout') }}" class="mt-3">
            @csrf
            <button class="btn btn-link p-0">Not you? Sign out</button>
        </form>
    @endif
</div>
@endsection

@extends('erp.layouts.guest', ['title' => 'Staff login - '.config('erp.name')])

@section('content')
    <div class="text-center mb-4">
        <div class="fw-bold fs-4">{{ config('erp.name') }}</div>
        <p class="text-muted mb-0">Staff sign in</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('erp.login.store') }}" class="d-grid gap-3">
        @csrf
        <div>
            <label for="email" class="form-label">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div>
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="form-check">
            <input id="remember" type="checkbox" class="form-check-input" name="remember" value="1">
            <label class="form-check-label" for="remember">Keep me signed in</label>
        </div>
        <button type="submit" class="btn btn-danger btn-lg">Sign in</button>
        <p class="text-muted small text-center mb-0">Forgot your password? Ask the Managing Director or HR to reset it.</p>
    </form>
@endsection

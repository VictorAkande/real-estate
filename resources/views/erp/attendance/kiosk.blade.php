@extends('erp.layouts.app', ['heading' => 'Attendance Kiosk', 'subheading' => now(config('erp.timezone'))->format('l, d F Y')])

@section('content')
<div class="row g-4">
    <div class="col-xl-5">
        <div class="erp-card p-4">
            <h2 class="h5 fw-bold">Sign in or sign out</h2>
            <p class="text-muted">Enter your own ERP email and password. The first time today signs you in; the next time signs you out.</p>
            <form method="POST" action="{{ route('erp.attendance.kiosk.store') }}" class="d-grid gap-3" autocomplete="off">
                @csrf
                <input class="form-control form-control-lg" type="email" name="email" placeholder="Email" required autofocus>
                <input class="form-control form-control-lg" type="password" name="password" placeholder="Password" required autocomplete="new-password">
                <button class="btn btn-danger btn-lg">Sign in / out</button>
            </form>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="erp-card p-4">
            <h2 class="h6 fw-bold mb-3">Recent today</h2>
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Name</th><th>In</th><th>Out</th></tr></thead>
                <tbody>
                @forelse ($today as $a)
                    <tr><td>{{ $a->staff->name }}</td><td>{{ $a->clockInLocal()->format('g:ia') }}</td><td>{{ $a->clockOutLocal()?->format('g:ia') ?? '—' }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-muted">Nobody yet today.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

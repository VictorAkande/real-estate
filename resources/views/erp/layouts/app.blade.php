@php
    $me = auth('erp')->user();
    $nav = [
        'Overview' => [
            ['Dashboard', 'erp.dashboard', 'erp.dashboard', $me->role !== 'attendance'],
        ],
        'Property & Allocation' => [
            ['Estates', 'erp.estates.index', 'erp.estates.*', $me->allows('estates.view')],
            ['List of Plots & Allocation', 'erp.plots.index', 'erp.plots.*', $me->allows('estates.view')],
        ],
        'Client Accounts' => [
            ['Clients', 'erp.clients.index', 'erp.clients.*|erp.purchases.*', $me->allows('clients.view')],
            ['Transactions & Bank Tellers', 'erp.payments.index', 'erp.payments.*', $me->allows('payments.view')],
            ['Generated Documents', 'erp.documents.index', 'erp.documents.*', $me->allows('documents.manage')],
            ['Payment Defaulters', 'erp.reports.defaulters', 'erp.reports.defaulters', $me->allows('reports.defaulters')],
            ['Payment Reporters', 'erp.reports.emails', 'erp.reports.emails', $me->allows('payments.view') || $me->allows('documents.manage')],
        ],
        'Site Stock Inventory' => [
            ['Sites & Stock', 'erp.sites.index', 'erp.sites.*', $me->allows('stock.manage') || $me->allows('stock.record')],
            ['Materials', 'erp.materials.index', 'erp.materials.*', $me->allows('stock.manage') || $me->allows('stock.record')],
        ],
        'Human Resources' => [
            ['Staff Records', 'erp.hr.staff', 'erp.hr.staff|erp.hr.show', $me->allows('hr.view')],
            ['Managers', 'erp.hr.managers', 'erp.hr.managers', $me->allows('hr.view')],
            ['Company Drivers', 'erp.hr.drivers', 'erp.hr.drivers', $me->allows('hr.view')],
            ['Staff Attendance', 'erp.attendance.index', 'erp.attendance.index', $me->allows('attendance.view')],
            ['Attendance Kiosk', 'erp.attendance.kiosk', 'erp.attendance.kiosk', $me->allows('attendance.kiosk')],
            ['Staff Weekly Reports', 'erp.staff-reports.index', 'erp.staff-reports.index', $me->allows('staff_reports.review')],
            ['Staff Queries', 'erp.queries.index', 'erp.queries.*', $me->allows('queries.issue')],
        ],
        'My Work' => [
            ['My Weekly Reports', 'erp.staff-reports.mine', 'erp.staff-reports.mine', $me->takesAttendance()],
            ['My Queries', 'erp.queries.index', 'erp.queries.*', $me->takesAttendance() && ! $me->allows('queries.issue')],
        ],
        'Management' => [
            ['Sales Performance', 'erp.reports.sales', 'erp.reports.sales', $me->allows('reports.sales')],
            ['Staff Accounts', 'erp.staff.index', 'erp.staff.*', $me->allows('staff.manage')],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ isset($heading) ? $heading.' - ' : '' }}{{ config('erp.name') }}</title>
    @vite(['resources/js/app.js', 'resources/css/app.css'])
    <style>
        .erp-sidebar { background: #0b0b0b; color: #e2e8f0; min-height: 100vh; }
        .erp-sidebar a { color: #cbd5e1; text-decoration: none; }
        .erp-sidebar a.active, .erp-sidebar a:hover { color: #fff; }
        .erp-sidebar a.active { font-weight: 700; }
        .erp-sidebar .erp-group { font-size: .72rem; letter-spacing: .08em; text-transform: uppercase; color: #94a3b8; }
        .erp-card { border: 1px solid var(--npc-border, #e5e7eb); border-radius: 14px; background: #fff; box-shadow: 0 10px 22px rgba(15, 23, 42, .05); }
        .erp-stat .label { color: #64748b; font-size: .85rem; }
        .erp-stat .value { font-size: 1.5rem; font-weight: 700; line-height: 1.2; }
        .erp-badge-completed { background: #dcfce7; color: #166534; }
        .erp-badge-pending { background: #fef3c7; color: #92400e; }
        .erp-badge-overdue { background: #fee2e2; color: #991b1b; }
        @media (max-width: 991.98px) { .erp-sidebar { min-height: auto; } }
    </style>
</head>
<body class="bg-light">
<div class="container-fluid">
    <div class="row">
        <aside class="col-lg-2 erp-sidebar p-4">
            <div class="mb-4">
                <a class="fw-bold text-white fs-5" href="{{ route('erp.dashboard') }}">{{ config('erp.name') }}</a>
                <div class="small mt-1">{{ $me->name }}</div>
                <div class="small text-secondary">{{ $me->roleLabel() }}</div>
            </div>
            <nav class="d-flex flex-column gap-3">
                @foreach ($nav as $group => $links)
                    @php $visible = array_filter($links, fn ($l) => $l[3]); @endphp
                    @if ($visible)
                        <div>
                            <div class="erp-group mb-2">{{ $group }}</div>
                            <div class="d-flex flex-column gap-2">
                                @foreach ($visible as [$label, $route, $pattern])
                                    <a class="{{ request()->routeIs(...explode('|', $pattern)) ? 'active' : '' }}" href="{{ route($route) }}">{{ $label }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </nav>
            <div class="mt-5 d-grid gap-2">
                <a class="btn btn-outline-light btn-sm" href="{{ route('erp.account.password') }}">Change password</a>
                <form method="POST" action="{{ route('erp.logout') }}" class="d-grid">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">Log out</button>
                </form>
            </div>
        </aside>
        <main class="col-lg-10 p-4 min-vh-100">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h1 class="h4 mb-1">{{ $heading ?? 'Dashboard' }}</h1>
                    @isset($subheading)<p class="text-muted mb-0">{{ $subheading }}</p>@endisset
                </div>
                @yield('actions')
            </div>

            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>

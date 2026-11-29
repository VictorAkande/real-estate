<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? config('erp.name') }}</title>
    @vite(['resources/js/app.js', 'resources/css/app.css'])
</head>
<body style="background: #0b0b0b;">
<div class="min-vh-100 d-flex align-items-center justify-content-center px-3 py-5">
    <div class="card shadow" style="max-width: {{ $width ?? '440px' }}; width: 100%; border-radius: 16px;">
        <div class="card-body p-4 p-md-5">
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>

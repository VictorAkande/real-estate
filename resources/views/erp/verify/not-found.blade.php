@extends('erp.layouts.guest', ['title' => 'Verification - '.config('erp.company.name')])

@section('content')
    <div class="text-center">
        <div class="fw-bold fs-5 mb-3">{{ config('erp.company.name') }}</div>
        <div class="alert alert-danger fw-semibold">Not verified</div>
        <p class="mb-0">We could not find this receipt or document in our records. It may not be genuine. Please contact us to confirm.</p>
        @if (config('erp.company.phone'))<p class="mt-2 mb-0">{{ config('erp.company.phone') }}</p>@endif
    </div>
@endsection

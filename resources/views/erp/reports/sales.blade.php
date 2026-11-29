@extends('erp.layouts.app', ['heading' => 'Sales Performance', 'subheading' => 'Properties sold and payments collected per marketer.'])

@section('content')
<div class="erp-card p-4">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Marketer</th><th>Role</th><th class="text-end">Properties sold</th><th class="text-end">Sales value</th><th class="text-end">Collected</th><th class="text-end">Transactions</th><th class="text-end">Collected %</th></tr></thead>
            <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="fw-semibold">{{ $row->staff->name }}</td>
                    <td>{{ $row->staff->roleLabel() }}</td>
                    <td class="text-end">{{ $row->sold }}</td>
                    <td class="text-end">@naira($row->sales_value)</td>
                    <td class="text-end">@naira($row->collected)</td>
                    <td class="text-end">{{ $row->transactions }}</td>
                    <td class="text-end">{{ $row->sales_value > 0 ? number_format($row->collected / $row->sales_value * 100, 1) : '0.0' }}%</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No sales have a marketer yet. Pick the marketer when creating a client's purchase.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

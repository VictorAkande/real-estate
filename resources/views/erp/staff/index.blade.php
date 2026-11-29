@extends('erp.layouts.app', ['heading' => 'Staff Accounts', 'subheading' => 'Who can sign in to the ERP, and which entry point they use.'])

@section('actions')
    <a class="btn btn-danger" href="{{ route('erp.staff.create') }}">Add staff account</a>
@endsection

@section('content')
<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-sm-4">
            <select name="role" class="form-select" onchange="this.form.submit()">
                <option value="">All roles</option>
                @foreach ($roles as $key => $label)
                    <option value="{{ $key }}" @selected(request('role') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Last sign-in</th><th></th></tr></thead>
            <tbody>
            @forelse ($staffMembers as $member)
                <tr>
                    <td>{{ $member->name }}</td>
                    <td>{{ $member->email }}</td>
                    <td>{{ $member->phone }}</td>
                    <td>{{ $member->roleLabel() }}</td>
                    <td>
                        @if ($member->is_active)
                            <span class="badge erp-badge-completed">Active</span>
                        @else
                            <span class="badge text-bg-secondary">Deactivated</span>
                        @endif
                    </td>
                    <td>{{ $member->last_login_at?->format('d M Y, g:ia') ?? 'Never' }}</td>
                    <td class="text-end">
                        @if (! $member->isMd() || auth('erp')->user()->isMd())
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('erp.staff.edit', $member) }}">Edit</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No staff accounts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $staffMembers->links() }}
</div>
@endsection

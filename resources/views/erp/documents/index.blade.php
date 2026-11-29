@extends('erp.layouts.app', ['heading' => 'Generated Documents', 'subheading' => 'Offer letters, allocation letters, deeds of assignment and land agreements.'])

@section('content')
<div class="erp-card p-4">
    <form class="row g-2 mb-3" method="GET">
        <div class="col-sm-5">
            <select name="type" class="form-select" onchange="this.form.submit()">
                <option value="">All document types</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>
    <p class="small text-muted">To generate a new document, open the client's purchase.</p>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Document no.</th><th>Type</th><th>Client</th><th>Estate</th><th>Generated</th><th>Emailed</th><th></th></tr></thead>
            <tbody>
            @forelse ($documents as $doc)
                <tr>
                    <td class="fw-semibold">{{ $doc->document_no }}</td>
                    <td>{{ $doc->typeLabel() }}</td>
                    <td><a href="{{ route('erp.purchases.show', $doc->purchase) }}">{{ $doc->purchase->client->full_name }}</a></td>
                    <td>{{ $doc->purchase->estate->name }}</td>
                    <td>{{ $doc->created_at->format('d M Y') }}{{ $doc->generatedBy ? ' · '.$doc->generatedBy->name : '' }}</td>
                    <td>{{ $doc->emailed_at?->format('d M Y') ?? '—' }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('erp.documents.show', $doc) }}" target="_blank">View</a> ·
                        <a href="{{ route('erp.documents.show', [$doc, 'download' => 1]) }}">PDF</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-muted">No documents yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $documents->links() }}
</div>
@endsection

@extends('erp.layouts.app', ['heading' => 'Upload existing clients', 'subheading' => 'Bring in client records you already keep, from a CSV file.'])

@section('content')
<div class="erp-card p-4" style="max-width: 760px;">
    <ol class="mb-4">
        <li>Download the <a href="{{ route('erp.clients.import.template') }}">template</a>, or save your own spreadsheet as CSV.</li>
        <li>The first row must hold the column names. Only <code>full_name</code> is required. Recognised columns: <code>{{ implode(', ', $columns) }}</code>.</li>
        <li>Upload the file. Each row becomes a client with its own client number. Rows with problems are skipped and listed afterwards.</li>
    </ol>
    <form method="POST" action="{{ route('erp.clients.import.store') }}" enctype="multipart/form-data" class="d-flex gap-2 flex-wrap">
        @csrf
        <input class="form-control" style="max-width: 420px" type="file" name="file" accept=".csv,text/csv" required>
        <button class="btn btn-danger">Upload</button>
    </form>
</div>
@endsection

@extends('erp.pdf.layout')

@section('title', 'Deed of Assignment '.$document->document_no)
@section('kind', 'deed of assignment')
@section('reference', 'Document no. '.$document->document_no)

@section('body')
    <div class="doc-title" style="text-align: center;">Deed of Assignment</div>
    <p style="text-align: center;" class="muted">{{ $document->document_no }}</p>

    <p><strong>THIS DEED OF ASSIGNMENT</strong> is made this {{ $document->created_at->format('jS') }} day of {{ $document->created_at->format('F, Y') }}</p>

    <p><strong>BETWEEN</strong> {{ strtoupper($company['name']) }}{{ $company['address'] ? ' of '.$company['address'] : '' }} (the "Assignor"), which expression shall include its successors-in-title and assigns, of the one part;</p>

    <p><strong>AND</strong> {{ strtoupper($client->full_name) }}{{ $client->address ? ' of '.$client->address : '' }} (the "Assignee"), which expression shall include the Assignee's heirs, personal representatives and assigns, of the other part.</p>

    <h3>Whereas</h3>
    <ol>
        <li>The Assignor is the owner of the land and building known as Plot {{ $plot?->plot_number ?? '____' }}, {{ $estate->name }}{{ $estate->address ? ', '.$estate->address : '' }}{{ $plot?->size_sqm ? ', measuring approximately '.rtrim(rtrim(number_format($plot->size_sqm, 2), '0'), '.').' square metres' : '' }} (the "Property").</li>
        <li>The Assignor has agreed to assign the Property to the Assignee for the sum of @naira($purchase->total_amount), which the Assignee has paid in full, as the Assignor acknowledges.</li>
    </ol>

    <h3>Now this deed witnesses</h3>
    <ol>
        <li>In consideration of the sum paid, the Assignor assigns to the Assignee all its rights, title and interest in the Property, to hold for the residue of the term granted to the Assignor.</li>
        <li>The Assignor covenants that it has good right to assign the Property and that the Assignee shall enjoy it without interruption by the Assignor or anyone claiming through it.</li>
        <li>The Assignee covenants to observe the estate's rules and to pay all rates and charges on the Property from the date of this deed.</li>
    </ol>

    <table width="100%" class="sign"><tr>
        <td><div class="sign-line">Signed for the Assignor<br>{{ $company['signatory_name'] ?: 'Authorised signatory' }}, {{ $company['signatory_title'] }}</div></td>
        <td><div class="sign-line">Signed by the Assignee<br>{{ $client->full_name }}</div></td>
    </tr><tr>
        <td><div class="sign-line" style="margin-top: 40px;">Witness name, address and signature</div></td>
        <td><div class="sign-line" style="margin-top: 40px;">Witness name, address and signature</div></td>
    </tr></table>
@endsection

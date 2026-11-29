@extends('erp.pdf.layout')

@section('title', 'Land Agreement '.$document->document_no)
@section('kind', 'land agreement')
@section('reference', 'Document no. '.$document->document_no)

@section('body')
    <div class="doc-title" style="text-align: center;">Land Agreement</div>
    <p style="text-align: center;" class="muted">{{ $document->document_no }}</p>

    <p><strong>THIS AGREEMENT</strong> is made this {{ $document->created_at->format('jS') }} day of {{ $document->created_at->format('F, Y') }}</p>

    <p><strong>BETWEEN</strong> {{ strtoupper($company['name']) }}{{ $company['address'] ? ' of '.$company['address'] : '' }} (the "Vendor") of the one part;</p>

    <p><strong>AND</strong> {{ strtoupper($client->full_name) }}{{ $client->address ? ' of '.$client->address : '' }} (the "Purchaser") of the other part.</p>

    <h3>The land</h3>
    <table class="grid">
        <tr><th>Estate</th><td>{{ $estate->name }}{{ $estate->address ? ', '.$estate->address : '' }}</td></tr>
        <tr><th>Plot number</th><td>{{ $plot?->plot_number ?? 'To be allocated' }}</td></tr>
        <tr><th>Size</th><td>{{ $plot?->size_sqm ? rtrim(rtrim(number_format($plot->size_sqm, 2), '0'), '.').' sqm' : '—' }}</td></tr>
        <tr><th>Purchase price</th><td>@naira($purchase->total_amount)</td></tr>
        <tr><th>Amount paid</th><td>@naira($totalPaid)</td></tr>
    </table>

    <h3>It is agreed</h3>
    <ol>
        <li>The Vendor sells and the Purchaser buys the land described above, free from encumbrances, for the purchase price, which the Purchaser has paid in full and the Vendor acknowledges.</li>
        <li>The Purchaser may take possession of the land from the date of this agreement and shall develop it in line with the estate's layout and rules.</li>
        <li>The Vendor shall give the Purchaser such further documents as are reasonably needed to perfect the Purchaser's title.</li>
        <li>The Purchaser shall pay any development, survey or statutory charges that apply to the land from the date of this agreement.</li>
    </ol>

    <table width="100%" class="sign"><tr>
        <td><div class="sign-line">Signed for the Vendor<br>{{ $company['signatory_name'] ?: 'Authorised signatory' }}, {{ $company['signatory_title'] }}</div></td>
        <td><div class="sign-line">Signed by the Purchaser<br>{{ $client->full_name }}</div></td>
    </tr><tr>
        <td><div class="sign-line" style="margin-top: 40px;">Witness name, address and signature</div></td>
        <td><div class="sign-line" style="margin-top: 40px;">Witness name, address and signature</div></td>
    </tr></table>
@endsection

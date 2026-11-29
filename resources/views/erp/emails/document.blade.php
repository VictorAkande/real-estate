<p>Dear {{ $purchase->client->full_name }},</p>
<p>Please find attached your <strong>{{ $document->typeLabel() }}</strong> ({{ $document->document_no }}) for your property at {{ $purchase->estate->name }}.</p>
<p>You can confirm this document is genuine by scanning its QR code, or here: <a href="{{ $document->verifyUrl() }}">{{ $document->verifyUrl() }}</a></p>
<p>Regards,<br>{{ $company['name'] }}@if ($company['phone'])<br>{{ $company['phone'] }}@endif</p>

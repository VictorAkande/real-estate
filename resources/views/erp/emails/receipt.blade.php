<p>Dear {{ $purchase->client->full_name }},</p>
<p>Thank you for your payment of <strong>₦{{ number_format($payment->amount, 2) }}</strong> on {{ $payment->payment_date->format('d F Y') }} towards your property at {{ $purchase->estate->name }}.</p>
<p>Your receipt <strong>{{ $payment->receipt_no }}</strong> is attached. Total paid so far: ₦{{ number_format($purchase->amountPaid(), 2) }}. Outstanding balance: ₦{{ number_format($purchase->balance(), 2) }}.</p>
<p>You can confirm the receipt at any time by scanning its QR code, or here: <a href="{{ $payment->verifyUrl() }}">{{ $payment->verifyUrl() }}</a></p>
<p>Regards,<br>{{ $company['name'] }}@if ($company['phone'])<br>{{ $company['phone'] }}@endif</p>

<?php

namespace App\Mail\Erp;

use App\Models\Erp\Payment;
use App\Support\Erp\PdfFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;

class ReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment) {}

    public function build(): self
    {
        $this->payment->loadMissing('purchase.client', 'purchase.estate');

        return $this->subject('Payment receipt '.$this->payment->receipt_no.' - '.config('erp.company.name'))
            ->view('erp.emails.receipt', [
                'payment' => $this->payment,
                'purchase' => $this->payment->purchase,
                'company' => config('erp.company'),
            ]);
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => PdfFactory::receipt($this->payment)->output(), PdfFactory::receiptFileName($this->payment))
                ->withMime('application/pdf'),
        ];
    }
}

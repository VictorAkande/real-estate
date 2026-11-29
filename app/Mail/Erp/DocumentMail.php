<?php

namespace App\Mail\Erp;

use App\Models\Erp\Document;
use App\Support\Erp\PdfFactory;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;

class DocumentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Document $document) {}

    public function build(): self
    {
        $this->document->loadMissing('purchase.client', 'purchase.estate');

        return $this->subject($this->document->typeLabel().' '.$this->document->document_no.' - '.config('erp.company.name'))
            ->view('erp.emails.document', [
                'document' => $this->document,
                'purchase' => $this->document->purchase,
                'company' => config('erp.company'),
            ]);
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => PdfFactory::document($this->document)->output(), $this->document->fileName())
                ->withMime('application/pdf'),
        ];
    }
}

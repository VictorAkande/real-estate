<?php

namespace App\Support\Erp;

use App\Models\Erp\Document;
use App\Models\Erp\Payment;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Builds the PDFs for receipts and client documents. The layouts live in
 * resources/views/erp/pdf, so the organisation's own formats can be
 * dropped in there.
 */
class PdfFactory
{
    public static function receipt(Payment $payment): \Barryvdh\DomPDF\PDF
    {
        $payment->loadMissing(['purchase.client', 'purchase.estate', 'purchase.plot', 'recordedBy']);
        $purchase = $payment->purchase;

        return Pdf::loadView('erp.pdf.receipt', [
            'payment' => $payment,
            'purchase' => $purchase,
            'client' => $purchase->client,
            'paidToDate' => $payment->cumulativePaid(),
            'totalPaid' => $purchase->amountPaid(),
            'balance' => $purchase->balance(),
            'completed' => $purchase->isFullyPaid(),
            'qr' => Qr::dataUri($payment->verifyUrl()),
            'company' => config('erp.company'),
        ])->setPaper('a4');
    }

    public static function document(Document $document): \Barryvdh\DomPDF\PDF
    {
        $document->loadMissing(['purchase.client', 'purchase.estate', 'purchase.plot', 'purchase.payments']);
        $purchase = $document->purchase;

        return Pdf::loadView('erp.pdf.'.str_replace('_', '-', $document->type), [
            'document' => $document,
            'purchase' => $purchase,
            'client' => $purchase->client,
            'estate' => $purchase->estate,
            'plot' => $purchase->plot,
            'totalPaid' => $purchase->amountPaid(),
            'balance' => $purchase->balance(),
            'qr' => Qr::dataUri($document->verifyUrl()),
            'company' => config('erp.company'),
        ])->setPaper('a4');
    }

    public static function receiptFileName(Payment $payment): string
    {
        return 'receipt-'.strtolower($payment->receipt_no).'.pdf';
    }
}

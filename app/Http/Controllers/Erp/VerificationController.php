<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Document;
use App\Models\Erp\Payment;
use Illuminate\View\View;

/**
 * Public pages opened by scanning the QR code on a receipt or document.
 * They confirm the record exists in the company's system and show its
 * current status. Only enough detail to verify is shown.
 */
class VerificationController extends Controller
{
    public function receipt(string $token): View
    {
        $payment = Payment::where('verify_token', $token)
            ->with(['purchase.client', 'purchase.estate', 'purchase.plot'])
            ->first();

        if (! $payment) {
            return view('erp.verify.not-found');
        }

        $purchase = $payment->purchase;

        return view('erp.verify.receipt', [
            'payment' => $payment,
            'purchase' => $purchase,
            'paidToDate' => $payment->cumulativePaid(),
            'totalPaid' => $purchase->amountPaid(),
            'balance' => $purchase->balance(),
            'completed' => $purchase->isFullyPaid(),
            'cancelled' => $purchase->status === 'cancelled',
        ]);
    }

    public function document(string $token): View
    {
        $document = Document::where('verify_token', $token)
            ->with(['purchase.client', 'purchase.estate', 'purchase.plot'])
            ->first();

        if (! $document) {
            return view('erp.verify.not-found');
        }

        $purchase = $document->purchase;

        return view('erp.verify.document', [
            'document' => $document,
            'purchase' => $purchase,
            'totalPaid' => $purchase->amountPaid(),
            'balance' => $purchase->balance(),
            'cancelled' => $purchase->status === 'cancelled',
        ]);
    }
}

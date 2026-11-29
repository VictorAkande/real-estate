<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Mail\Erp\ReceiptMail;
use App\Models\Erp\EmailLog;
use App\Models\Erp\Estate;
use App\Models\Erp\Payment;
use App\Models\Erp\Purchase;
use App\Support\Erp\PdfFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PaymentController extends Controller
{
    /** All transactions recorded by the Accountant. */
    public function index(Request $request): View
    {
        $estateId = $request->integer('estate_id') ?: null;
        $from = $request->date('from');
        $to = $request->date('to');

        $query = Payment::query()
            ->with(['purchase.client', 'purchase.estate', 'purchase.plot'])
            ->when($estateId, fn ($q) => $q->whereHas('purchase', fn ($p) => $p->where('estate_id', $estateId)))
            ->when($from, fn ($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('payment_date', '<=', $to));

        return view('erp.payments.index', [
            'payments' => (clone $query)->orderByDesc('payment_date')->orderByDesc('id')->paginate(30)->withQueryString(),
            'count' => (clone $query)->count(),
            'value' => (float) (clone $query)->sum('amount'),
            'estates' => Estate::orderBy('name')->get(),
            'estateId' => $estateId,
        ]);
    }

    public function create(Purchase $purchase): View|RedirectResponse
    {
        if ($purchase->status === 'cancelled') {
            return redirect()->route('erp.purchases.show', $purchase)->withErrors(['amount' => 'This purchase has been cancelled.']);
        }

        $purchase->load(['client', 'estate', 'plot']);

        return view('erp.payments.create', ['purchase' => $purchase, 'methods' => Payment::METHODS]);
    }

    public function store(Request $request, Purchase $purchase): RedirectResponse
    {
        abort_if($purchase->status === 'cancelled', 422, 'This purchase has been cancelled.');

        $balance = $purchase->balance();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:'.$balance],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'transaction_ref' => ['nullable', 'string', 'max:255'],
            'teller' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:8192'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'email_receipt' => ['sometimes', 'boolean'],
        ], [
            'amount.max' => 'The amount cannot be more than the outstanding balance of ₦'.number_format($balance, 2).'.',
        ]);

        if ($request->hasFile('teller')) {
            $file = $request->file('teller');
            $data['teller_path'] = $file->store('erp/tellers/'.now()->format('Y/m'), config('erp.uploads_disk'));
            $data['teller_original_name'] = $file->getClientOriginalName();
        }

        unset($data['teller'], $data['email_receipt']);

        $payment = $purchase->payments()->create([...$data, 'recorded_by' => Auth::guard('erp')->id()]);

        $message = "Payment recorded. Receipt {$payment->receipt_no} generated.";

        if ($request->boolean('email_receipt')) {
            $message .= ' '.$this->sendReceipt($payment);
        }

        return redirect()->route('erp.payments.show', $payment)->with('status', $message);
    }

    public function show(Payment $payment): View
    {
        $payment->load(['purchase.client', 'purchase.estate', 'purchase.plot', 'recordedBy']);

        return view('erp.payments.show', ['payment' => $payment, 'purchase' => $payment->purchase]);
    }

    /** The bank teller / proof of payment file, only for signed-in staff. */
    public function teller(Payment $payment): Response
    {
        $disk = Storage::disk(config('erp.uploads_disk'));

        abort_unless($payment->teller_path && $disk->exists($payment->teller_path), 404);

        return $disk->response($payment->teller_path, $payment->teller_original_name);
    }

    public function receipt(Request $request, Payment $payment): Response
    {
        $pdf = PdfFactory::receipt($payment);
        $name = PdfFactory::receiptFileName($payment);

        return $request->boolean('download') ? $pdf->download($name) : $pdf->stream($name);
    }

    public function email(Payment $payment): RedirectResponse
    {
        return back()->with('status', $this->sendReceipt($payment));
    }

    private function sendReceipt(Payment $payment): string
    {
        $email = $payment->purchase->client->email;

        if (! $email) {
            return 'The client has no email address, so the receipt was not emailed.';
        }

        $sent = EmailLog::send(new ReceiptMail($payment), $email, [
            'kind' => 'receipt',
            'client_id' => $payment->purchase->client_id,
            'payment_id' => $payment->id,
        ]);

        if (! $sent) {
            return "The receipt could not be emailed to {$email}. Check the mail settings, then use Email to client.";
        }

        $payment->forceFill(['emailed_at' => now()])->saveQuietly();

        return "Receipt emailed to {$email}.";
    }
}

<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Mail\Erp\DocumentMail;
use App\Models\Erp\Document;
use App\Models\Erp\EmailLog;
use App\Models\Erp\Purchase;
use App\Support\Erp\PdfFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->input('type');

        $documents = Document::with(['purchase.client', 'purchase.estate', 'generatedBy'])
            ->when(array_key_exists((string) $type, Document::TYPES), fn ($q) => $q->where('type', $type))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('erp.documents.index', ['documents' => $documents, 'types' => Document::TYPES, 'type' => $type]);
    }

    public function store(Request $request, Purchase $purchase): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Document::TYPES))],
        ]);

        if ($reason = $purchase->documentBlocker($data['type'])) {
            return back()->withErrors(['type' => Document::TYPES[$data['type']].': '.$reason]);
        }

        $document = $purchase->documents()->create([
            'type' => $data['type'],
            'generated_by' => Auth::guard('erp')->id(),
        ]);

        return back()->with('status', "{$document->typeLabel()} {$document->document_no} generated.");
    }

    public function show(Request $request, Document $document): Response
    {
        $pdf = PdfFactory::document($document);

        return $request->boolean('download') ? $pdf->download($document->fileName()) : $pdf->stream($document->fileName());
    }

    public function email(Document $document): RedirectResponse
    {
        $email = $document->purchase->client->email;

        if (! $email) {
            return back()->withErrors(['email' => 'The client has no email address. Add one on their record first.']);
        }

        $sent = EmailLog::send(new DocumentMail($document), $email, [
            'kind' => 'document',
            'client_id' => $document->purchase->client_id,
            'payment_id' => null,
            'document_id' => $document->id,
        ]);

        if (! $sent) {
            return back()->withErrors(['email' => "The document could not be emailed to {$email}. Check the mail settings and try again."]);
        }

        $document->forceFill(['emailed_at' => now(), 'emailed_to' => $email])->saveQuietly();

        return back()->with('status', "{$document->typeLabel()} emailed to {$email}.");
    }
}

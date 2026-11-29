<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Client;
use App\Models\Erp\Estate;
use App\Models\Erp\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    private const IMPORT_COLUMNS = ['full_name', 'email', 'phone', 'address', 'occupation', 'next_of_kin_name', 'next_of_kin_phone', 'notes'];

    public function index(Request $request): View
    {
        $estateId = $request->integer('estate_id') ?: null;
        $search = trim((string) $request->input('q'));

        $clients = Client::query()
            ->withCount('purchases')
            ->addSelect([
                'total_paid' => Payment::query()
                    ->selectRaw('coalesce(sum(erp_payments.amount), 0)')
                    ->join('erp_purchases', 'erp_purchases.id', '=', 'erp_payments.purchase_id')
                    ->whereColumn('erp_purchases.client_id', 'erp_clients.id'),
            ])
            ->when($estateId, fn ($q) => $q->whereHas('purchases', fn ($p) => $p->where('estate_id', $estateId)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('client_no', 'like', "%{$search}%")))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'clients' => Client::count(),
            'transactions' => Payment::count(),
            'value' => (float) Payment::sum('amount'),
            'month_transactions' => Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'month_value' => (float) Payment::whereBetween('payment_date', [now()->startOfMonth(), now()->endOfMonth()])->sum('amount'),
        ];

        return view('erp.clients.index', [
            'clients' => $clients,
            'summary' => $summary,
            'estates' => Estate::orderBy('name')->get(),
            'estateId' => $estateId,
            'search' => $search,
        ]);
    }

    public function show(Client $client): View
    {
        $purchases = $client->purchases()
            ->with(['estate', 'plot', 'marketer', 'payments', 'documents'])
            ->withSum('payments', 'amount')
            ->latest()
            ->get();

        return view('erp.clients.show', compact('client', 'purchases'));
    }

    public function create(): View
    {
        return view('erp.clients.form', ['client' => new Client]);
    }

    public function store(Request $request): RedirectResponse
    {
        $client = Client::create([...$this->validated($request), 'created_by' => Auth::guard('erp')->id()]);

        return redirect()->route('erp.clients.show', $client)->with('status', "Client {$client->client_no} created. Next, add the property they are buying.");
    }

    public function edit(Client $client): View
    {
        return view('erp.clients.form', compact('client'));
    }

    public function update(Request $request, Client $client): RedirectResponse
    {
        $client->update($this->validated($request));

        return redirect()->route('erp.clients.show', $client)->with('status', 'Client details updated.');
    }

    public function importForm(): View
    {
        return view('erp.clients.import', ['columns' => self::IMPORT_COLUMNS]);
    }

    public function importTemplate(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::IMPORT_COLUMNS);
            fputcsv($out, ['Adaeze Okafor', 'adaeze@example.com', '08030000000', '12 Ring Road, Ibadan', 'Banker', 'Chidi Okafor', '08031111111', '']);
            fclose($out);
        }, 'clients-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    /** Upload existing clients' records from a CSV file. */
    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);

        if (! $header) {
            return back()->withErrors(['file' => 'The file is empty.']);
        }

        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))), $header);

        if (! in_array('full_name', $header, true)) {
            return back()->withErrors(['file' => 'The first row must contain column names, including full_name. Download the template to see the format.']);
        }

        $created = 0;
        $errors = [];
        $line = 1;

        DB::transaction(function () use ($handle, $header, &$created, &$errors, &$line) {
            while (($row = fgetcsv($handle)) !== false) {
                $line++;

                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $record = [];
                foreach (self::IMPORT_COLUMNS as $column) {
                    $index = array_search($column, $header, true);
                    $value = $index === false ? null : trim((string) ($row[$index] ?? ''));
                    $record[$column] = $value === '' ? null : $value;
                }

                $validator = Validator::make($record, [
                    'full_name' => ['required', 'string', 'max:255'],
                    'email' => ['nullable', 'email', 'max:255'],
                    'phone' => ['nullable', 'string', 'max:30'],
                ]);

                if ($validator->fails()) {
                    $errors[] = "Row {$line}: ".implode(' ', $validator->errors()->all());

                    continue;
                }

                Client::create([...$record, 'created_by' => Auth::guard('erp')->id()]);
                $created++;
            }
        });

        fclose($handle);

        $message = "{$created} clients imported.";

        return redirect()->route('erp.clients.index')
            ->with('status', $message)
            ->with('import_errors', array_slice($errors, 0, 50));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'next_of_kin_name' => ['nullable', 'string', 'max:255'],
            'next_of_kin_phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}

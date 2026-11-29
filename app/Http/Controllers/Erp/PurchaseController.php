<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Client;
use App\Models\Erp\Document;
use App\Models\Erp\Estate;
use App\Models\Erp\Plot;
use App\Models\Erp\Purchase;
use App\Models\Erp\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function create(Client $client): View
    {
        return view('erp.purchases.create', [
            'client' => $client,
            'estates' => Estate::where('status', 'active')->orderBy('name')->get(),
            'marketers' => Staff::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'estate_id' => ['required', Rule::exists('erp_estates', 'id')],
            'property_type' => ['required', Rule::in(array_keys(Purchase::PROPERTY_TYPES))],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'plan_months' => ['required', 'integer', 'min:1', 'max:120'],
            'start_date' => ['required', 'date'],
            'marketer_id' => ['nullable', Rule::exists('erp_staff', 'id')],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $purchase = $client->purchases()->create([
            ...$data,
            'status' => 'active',
            'created_by' => Auth::guard('erp')->id(),
        ]);

        return redirect()->route('erp.purchases.show', $purchase)->with('status', "Purchase {$purchase->reference} created.");
    }

    public function show(Purchase $purchase): View
    {
        $purchase->load(['client', 'estate', 'plot', 'marketer', 'allocatedBy', 'payments.recordedBy', 'documents.generatedBy']);

        $staff = Auth::guard('erp')->user();

        return view('erp.purchases.show', [
            'purchase' => $purchase,
            'availablePlots' => $staff->allows('plots.allocate') && ! $purchase->plot_id
                ? Plot::where('estate_id', $purchase->estate_id)->available()->orderByRaw('length(plot_number), plot_number')->get()
                : collect(),
            'documentTypes' => Document::TYPES,
            'staff' => $staff,
        ]);
    }

    public function allocate(Request $request, Purchase $purchase): RedirectResponse
    {
        $request->validate(['plot_id' => ['required', 'integer']]);

        if ($purchase->status === 'cancelled') {
            return back()->withErrors(['plot_id' => 'This purchase has been cancelled.']);
        }

        if ($purchase->plot_id) {
            return back()->withErrors(['plot_id' => 'A plot is already allocated to this purchase.']);
        }

        $allocated = DB::transaction(function () use ($request, $purchase) {
            // Claim the plot only if it is still free, so two people can't allocate it at once.
            $updated = Plot::whereKey($request->integer('plot_id'))
                ->where('estate_id', $purchase->estate_id)
                ->whereNull('purchase_id')
                ->update(['purchase_id' => $purchase->id]);

            if (! $updated) {
                return false;
            }

            $purchase->forceFill([
                'plot_id' => $request->integer('plot_id'),
                'allocated_at' => now(),
                'allocated_by' => Auth::guard('erp')->id(),
            ])->save();

            return true;
        });

        if (! $allocated) {
            return back()->withErrors(['plot_id' => 'That plot is no longer available in this estate. Pick another.']);
        }

        return back()->with('status', 'Plot '.$purchase->fresh('plot')->plot->plot_number.' allocated.');
    }

    public function deallocate(Purchase $purchase): RedirectResponse
    {
        if (! $purchase->plot_id) {
            return back();
        }

        DB::transaction(function () use ($purchase) {
            Plot::whereKey($purchase->plot_id)->update(['purchase_id' => null]);
            $purchase->forceFill(['plot_id' => null, 'allocated_at' => null, 'allocated_by' => null])->save();
        });

        return back()->with('status', 'Plot allocation removed. The plot is available again.');
    }

    public function cancel(Purchase $purchase): RedirectResponse
    {
        DB::transaction(function () use ($purchase) {
            if ($purchase->plot_id) {
                Plot::whereKey($purchase->plot_id)->update(['purchase_id' => null]);
            }

            $purchase->forceFill(['status' => 'cancelled', 'plot_id' => null, 'allocated_at' => null, 'allocated_by' => null])->save();
        });

        return back()->with('status', "Purchase {$purchase->reference} cancelled and any plot released.");
    }
}

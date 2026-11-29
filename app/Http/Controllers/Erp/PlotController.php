<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Estate;
use App\Models\Erp\Plot;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlotController extends Controller
{
    /** List of plots and plot allocation across all estates, filterable by estate. */
    public function index(Request $request): View
    {
        $estateId = $request->integer('estate_id') ?: null;
        $status = $request->input('status');

        $base = Plot::query()->when($estateId, fn ($q) => $q->where('estate_id', $estateId));

        $totals = [
            'total' => (clone $base)->count(),
            'available' => (clone $base)->available()->count(),
            'allocated' => (clone $base)->allocated()->count(),
        ];

        $plots = (clone $base)
            ->with(['estate', 'purchase.client'])
            ->when($status === 'available', fn ($q) => $q->available())
            ->when($status === 'allocated', fn ($q) => $q->allocated())
            ->orderBy('estate_id')
            ->orderByRaw('length(plot_number), plot_number')
            ->paginate(50)
            ->withQueryString();

        return view('erp.plots.index', [
            'plots' => $plots,
            'totals' => $totals,
            'estates' => Estate::orderBy('name')->get(),
            'estateId' => $estateId,
            'status' => $status,
        ]);
    }

    public function store(Request $request, Estate $estate): RedirectResponse
    {
        $data = $request->validate([
            'plot_number' => ['required', 'string', 'max:50', Rule::unique('erp_plots')->where('estate_id', $estate->id)],
            'size_sqm' => ['nullable', 'numeric', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $estate->plots()->create([
            'plot_number' => $data['plot_number'],
            'size_sqm' => $data['size_sqm'] ?? $estate->default_plot_size_sqm,
            'price' => $data['price'] ?? $estate->default_plot_price,
        ]);

        return back()->with('status', "Plot {$data['plot_number']} added.");
    }

    /** Create a numbered run of plots, e.g. prefix "A" from 1 to 40 makes A1 … A40. */
    public function bulkStore(Request $request, Estate $estate): RedirectResponse
    {
        $data = $request->validate([
            'prefix' => ['nullable', 'string', 'max:20'],
            'from' => ['required', 'integer', 'min:1'],
            'to' => ['required', 'integer', 'gte:from', 'lte:'.($request->integer('from') + 499)],
        ], ['to.lte' => 'You can add up to 500 plots at a time.']);

        $existing = $estate->plots()->pluck('plot_number')->all();
        $created = 0;

        for ($n = $data['from']; $n <= $data['to']; $n++) {
            $number = ($data['prefix'] ?? '').$n;

            if (in_array($number, $existing, true)) {
                continue;
            }

            $estate->plots()->create([
                'plot_number' => $number,
                'size_sqm' => $estate->default_plot_size_sqm,
                'price' => $estate->default_plot_price,
            ]);
            $created++;
        }

        $skipped = ($data['to'] - $data['from'] + 1) - $created;

        return back()->with('status', "{$created} plots added.".($skipped ? " {$skipped} already existed and were skipped." : ''));
    }

    public function update(Request $request, Plot $plot): RedirectResponse
    {
        $data = $request->validate([
            'plot_number' => ['required', 'string', 'max:50', Rule::unique('erp_plots')->where('estate_id', $plot->estate_id)->ignore($plot)],
            'size_sqm' => ['nullable', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
        ]);

        $plot->update($data);

        return back()->with('status', "Plot {$plot->plot_number} updated.");
    }

    public function destroy(Plot $plot): RedirectResponse
    {
        if ($plot->isAllocated()) {
            return back()->withErrors(['plot' => "Plot {$plot->plot_number} is allocated to a client, so it cannot be deleted."]);
        }

        $plot->delete();

        return back()->with('status', "Plot {$plot->plot_number} deleted.");
    }
}

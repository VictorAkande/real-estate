<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Estate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EstateController extends Controller
{
    public function index(): View
    {
        $estates = Estate::withPlotStats()->orderBy('name')->get();

        return view('erp.estates.index', compact('estates'));
    }

    public function show(Estate $estate): View
    {
        $estate = Estate::withPlotStats()->findOrFail($estate->id);

        $plots = $estate->plots()->with('purchase.client')->orderByRaw('length(plot_number), plot_number')->get();

        $clients = $estate->purchases()->notCancelled()->with(['client', 'plot'])->withSum('payments', 'amount')->latest()->get();

        return view('erp.estates.show', compact('estate', 'plots', 'clients'));
    }

    public function create(): View
    {
        return view('erp.estates.form', ['estate' => new Estate(['status' => 'active'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);

        $estate = Estate::create($data);

        return redirect()->route('erp.estates.show', $estate)->with('status', 'Estate created. Add its plots below.');
    }

    public function edit(Estate $estate): View
    {
        return view('erp.estates.form', compact('estate'));
    }

    public function update(Request $request, Estate $estate): RedirectResponse
    {
        $data = $this->validated($request);

        if ($data['name'] !== $estate->name) {
            $data['slug'] = $this->uniqueSlug($data['name'], $estate->id);
        }

        $estate->update($data);

        return redirect()->route('erp.estates.show', $estate)->with('status', 'Estate updated.');
    }

    public function destroy(Estate $estate): RedirectResponse
    {
        if ($estate->purchases()->exists()) {
            return back()->withErrors(['estate' => 'This estate has client purchases, so it cannot be deleted. Set it to inactive instead.']);
        }

        $estate->delete();

        return redirect()->route('erp.estates.index')->with('status', 'Estate deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'default_plot_price' => ['required', 'numeric', 'min:0'],
            'default_plot_size_sqm' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'estate';
        $slug = $base;
        $i = 2;

        while (Estate::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}

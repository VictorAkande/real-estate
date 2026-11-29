<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\Erp\Estate;
use App\Models\Erp\Material;
use App\Models\Erp\Site;
use App\Models\Erp\Staff;
use App\Models\Erp\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Construction sites and their stock of materials. */
class SiteController extends Controller
{
    public function index(): View
    {
        $me = Auth::guard('erp')->user();

        $sites = Site::visibleTo($me)->with(['estate', 'supervisor'])->withCount('movements')->orderBy('name')->get();

        return view('erp.sites.index', ['sites' => $sites, 'me' => $me]);
    }

    public function create(): View
    {
        return view('erp.sites.form', $this->formData(new Site(['status' => 'active'])));
    }

    public function store(Request $request): RedirectResponse
    {
        $site = Site::create($this->validated($request));

        return redirect()->route('erp.sites.show', $site)->with('status', 'Site created.');
    }

    public function edit(Site $site): View
    {
        return view('erp.sites.form', $this->formData($site));
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        $site->update($this->validated($request));

        return redirect()->route('erp.sites.show', $site)->with('status', 'Site updated.');
    }

    public function show(Request $request, Site $site): View
    {
        $me = Auth::guard('erp')->user();

        abort_unless($me->allows('stock.manage') || $site->supervisor_id === $me->id, 403, 'You can only see sites you supervise.');

        $materialId = $request->integer('material_id') ?: null;

        return view('erp.sites.show', [
            'site' => $site->load(['estate', 'supervisor']),
            'levels' => $site->stockLevels(),
            'movements' => $site->movements()
                ->with(['material', 'recordedBy'])
                ->when($materialId, fn ($q) => $q->where('material_id', $materialId))
                ->latest('movement_date')->latest('id')
                ->paginate(30)->withQueryString(),
            'materials' => Material::orderBy('name')->get(),
            'materialId' => $materialId,
            'canRecord' => $site->canBeRecordedBy($me),
        ]);
    }

    /** Record materials received at, or issued from, a site. */
    public function storeMovement(Request $request, Site $site): RedirectResponse
    {
        abort_unless($site->canBeRecordedBy(Auth::guard('erp')->user()), 403, 'You can only record stock for sites you supervise.');

        $data = $request->validate([
            'type' => ['required', Rule::in(['received', 'issued'])],
            'material_id' => ['required', Rule::exists('erp_materials', 'id')],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'movement_date' => ['required', 'date', 'before_or_equal:today'],
            'party' => ['nullable', 'string', 'max:255'],
            'purpose' => [$request->input('type') === 'issued' ? 'required' : 'nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'purpose.required' => 'Say what the issued materials are for.',
        ]);

        $material = Material::findOrFail($data['material_id']);

        $result = DB::transaction(function () use ($site, $data, $material) {
            if ($data['type'] === 'issued') {
                // Lock the site's rows so two issues can't both pass the balance check.
                StockMovement::where('site_id', $site->id)->where('material_id', $material->id)->lockForUpdate()->get();
                $onHand = $site->onHand($material->id);

                if ((float) $data['quantity'] > $onHand) {
                    return "Only {$this->qty($onHand)} {$material->unit} of {$material->name} on hand at this site.";
                }
            }

            $site->movements()->create([...$data, 'recorded_by' => Auth::guard('erp')->id()]);

            return null;
        });

        if ($result) {
            return back()->withInput()->withErrors(['quantity' => $result]);
        }

        $verb = $data['type'] === 'received' ? 'received' : 'issued';

        return back()->with('status', "{$this->qty($data['quantity'])} {$material->unit} of {$material->name} {$verb}. On hand now: {$this->qty($site->onHand($material->id))} {$material->unit}.");
    }

    public function materials(): View
    {
        return view('erp.sites.materials', ['materials' => Material::withCount('movements')->orderBy('name')->get()]);
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('erp_materials', 'name')],
            'unit' => ['required', 'string', 'max:30'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
        ]);

        Material::create($data);

        return back()->with('status', "{$data['name']} added to the materials list.");
    }

    public function updateMaterial(Request $request, Material $material): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('erp_materials', 'name')->ignore($material)],
            'unit' => ['required', 'string', 'max:30'],
            'reorder_level' => ['nullable', 'numeric', 'min:0'],
        ]);

        $material->update($data);

        return back()->with('status', "{$material->name} updated.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'estate_id' => ['nullable', Rule::exists('erp_estates', 'id')],
            'supervisor_id' => ['nullable', Rule::exists('erp_staff', 'id')],
            'status' => ['required', Rule::in(['active', 'completed', 'paused'])],
        ]);
    }

    private function formData(Site $site): array
    {
        return [
            'site' => $site,
            'estates' => Estate::orderBy('name')->get(),
            'supervisors' => Staff::where('is_active', true)->whereIn('role', ['site_supervisor', 'manager', 'head_admin'])->orderBy('name')->get(),
        ];
    }

    private function qty(float|string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2), '0'), '.');
    }
}

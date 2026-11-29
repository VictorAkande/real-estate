<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Site extends Model
{
    protected $table = 'erp_sites';

    protected $fillable = [
        'name',
        'location',
        'estate_id',
        'supervisor_id',
        'status',
    ];

    public function estate()
    {
        return $this->belongsTo(Estate::class);
    }

    public function supervisor()
    {
        return $this->belongsTo(Staff::class, 'supervisor_id');
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /** Sites this staff member may see: all for stock managers, otherwise only those they supervise. */
    public function scopeVisibleTo($query, Staff $staff)
    {
        return $staff->allows('stock.manage') ? $query : $query->where('supervisor_id', $staff->id);
    }

    public function canBeRecordedBy(Staff $staff): bool
    {
        return $staff->allows('stock.manage') || ($staff->allows('stock.record') && $this->supervisor_id === $staff->id);
    }

    /**
     * Stock per material at this site: received, issued and on hand.
     *
     * @return Collection<int, object>
     */
    public function stockLevels(): Collection
    {
        $totals = StockMovement::where('site_id', $this->id)
            ->selectRaw("material_id,
                sum(case when type = 'received' then quantity else 0 end) as received,
                sum(case when type = 'issued' then quantity else 0 end) as issued")
            ->groupBy('material_id')
            ->get()
            ->keyBy('material_id');

        return Material::whereIn('id', $totals->keys())->orderBy('name')->get()
            ->map(function (Material $material) use ($totals) {
                $received = (float) $totals[$material->id]->received;
                $issued = (float) $totals[$material->id]->issued;
                $onHand = round($received - $issued, 2);

                return (object) [
                    'material' => $material,
                    'received' => $received,
                    'issued' => $issued,
                    'on_hand' => $onHand,
                    'low' => $material->reorder_level !== null && $onHand <= (float) $material->reorder_level,
                ];
            });
    }

    public function onHand(int $materialId): float
    {
        $row = StockMovement::where('site_id', $this->id)->where('material_id', $materialId)
            ->selectRaw("sum(case when type = 'received' then quantity else -quantity end) as balance")
            ->first();

        return round((float) ($row->balance ?? 0), 2);
    }
}

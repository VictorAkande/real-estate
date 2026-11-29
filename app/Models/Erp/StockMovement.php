<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $table = 'erp_stock_movements';

    protected $fillable = [
        'site_id',
        'material_id',
        'type',
        'quantity',
        'movement_date',
        'party',
        'purpose',
        'reference',
        'notes',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'movement_date' => 'date',
        ];
    }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(Staff::class, 'recorded_by');
    }
}

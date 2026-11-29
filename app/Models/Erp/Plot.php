<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Plot extends Model
{
    protected $table = 'erp_plots';

    protected $fillable = [
        'estate_id',
        'plot_number',
        'size_sqm',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'size_sqm' => 'decimal:2',
            'price' => 'decimal:2',
        ];
    }

    public function estate()
    {
        return $this->belongsTo(Estate::class);
    }

    /** The purchase this plot is allocated to, if any. */
    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function isAllocated(): bool
    {
        return $this->purchase_id !== null;
    }

    public function scopeAvailable($query)
    {
        return $query->whereNull('purchase_id');
    }

    public function scopeAllocated($query)
    {
        return $query->whereNotNull('purchase_id');
    }
}

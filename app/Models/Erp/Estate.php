<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Estate extends Model
{
    protected $table = 'erp_estates';

    protected $fillable = [
        'name',
        'slug',
        'address',
        'description',
        'default_plot_price',
        'default_plot_size_sqm',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'default_plot_price' => 'decimal:2',
            'default_plot_size_sqm' => 'decimal:2',
        ];
    }

    public function plots()
    {
        return $this->hasMany(Plot::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function clients()
    {
        return $this->belongsToMany(Client::class, 'erp_purchases')->distinct();
    }

    /**
     * Adds plots_count, allocated_plots_count, available_plots_count and clients_count.
     */
    public function scopeWithPlotStats($query)
    {
        return $query->withCount([
            'plots',
            'plots as allocated_plots_count' => fn ($q) => $q->whereNotNull('purchase_id'),
            'plots as available_plots_count' => fn ($q) => $q->whereNull('purchase_id'),
        ])->addSelect([
            'clients_count' => Purchase::query()
                ->selectRaw('count(distinct client_id)')
                ->whereColumn('estate_id', 'erp_estates.id')
                ->where('status', '!=', 'cancelled'),
        ]);
    }
}

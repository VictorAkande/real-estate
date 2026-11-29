<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Material extends Model
{
    protected $table = 'erp_materials';

    protected $fillable = [
        'name',
        'unit',
        'reorder_level',
    ];

    protected function casts(): array
    {
        return ['reorder_level' => 'decimal:2'];
    }

    public function movements()
    {
        return $this->hasMany(StockMovement::class);
    }
}

<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class StaffReport extends Model
{
    protected $table = 'erp_staff_reports';

    protected $fillable = [
        'staff_id',
        'week_start',
        'accomplishments',
        'challenges',
        'next_week_plan',
    ];

    protected function casts(): array
    {
        return [
            'week_start' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(Staff::class, 'reviewed_by');
    }

    public function weekLabel(): string
    {
        return $this->week_start->format('d M').' – '.$this->week_start->copy()->addDays(6)->format('d M Y');
    }
}

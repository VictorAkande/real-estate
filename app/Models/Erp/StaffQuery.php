<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

/** A formal query issued to a staff member, and their response. */
class StaffQuery extends Model
{
    protected $table = 'erp_staff_queries';

    protected $fillable = [
        'staff_id',
        'issued_by',
        'subject',
        'body',
        'respond_by',
    ];

    protected function casts(): array
    {
        return [
            'respond_by' => 'date',
            'responded_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    public function issuer()
    {
        return $this->belongsTo(Staff::class, 'issued_by');
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->respond_by !== null && $this->respond_by->lt(now()->startOfDay());
    }
}

<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Broadcast extends Model
{
    protected $table = 'erp_broadcasts';

    protected $fillable = [
        'title',
        'body',
        'sent_by',
    ];

    public function sender()
    {
        return $this->belongsTo(Staff::class, 'sent_by');
    }
}

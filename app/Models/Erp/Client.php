<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $table = 'erp_clients';

    protected $fillable = [
        'full_name',
        'email',
        'phone',
        'address',
        'occupation',
        'next_of_kin_name',
        'next_of_kin_phone',
        'notes',
        'created_by',
    ];

    protected static function booted(): void
    {
        static::created(function (Client $client) {
            $client->client_no = config('erp.numbering.client').str_pad((string) $client->id, 5, '0', STR_PAD_LEFT);
            $client->saveQuietly();
        });
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function payments()
    {
        return $this->hasManyThrough(Payment::class, Purchase::class);
    }
}

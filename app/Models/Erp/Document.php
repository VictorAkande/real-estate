<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Document extends Model
{
    protected $table = 'erp_documents';

    protected $fillable = [
        'purchase_id',
        'type',
        'generated_by',
    ];

    protected $hidden = ['verify_token'];

    public const TYPES = [
        'offer_letter' => 'Offer Letter',
        'allocation_letter' => 'Final Letter of Allocation',
        'deed_of_assignment' => 'Deed of Assignment',
        'land_agreement' => 'Land Agreement',
    ];

    protected function casts(): array
    {
        return [
            'emailed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Document $document) {
            $document->verify_token ??= Str::random(48);
        });

        static::created(function (Document $document) {
            $document->document_no = config('erp.numbering.document').str_pad((string) $document->id, 6, '0', STR_PAD_LEFT);
            $document->saveQuietly();
        });
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function generatedBy()
    {
        return $this->belongsTo(Staff::class, 'generated_by');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }

    public function verifyUrl(): string
    {
        return route('erp.verify.document', $this->verify_token);
    }

    public function fileName(): string
    {
        return Str::slug($this->typeLabel().' '.$this->document_no).'.pdf';
    }
}

<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $table = 'erp_payments';

    protected $fillable = [
        'purchase_id',
        'amount',
        'payment_date',
        'method',
        'bank_name',
        'transaction_ref',
        'teller_path',
        'teller_original_name',
        'notes',
        'recorded_by',
    ];

    protected $hidden = ['verify_token'];

    public const METHODS = [
        'bank_transfer' => 'Bank transfer',
        'bank_deposit' => 'Bank deposit (teller)',
        'pos' => 'POS',
        'cash' => 'Cash',
        'cheque' => 'Cheque',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'emailed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment) {
            $payment->verify_token ??= Str::random(48);
        });

        static::created(function (Payment $payment) {
            $payment->receipt_no = config('erp.numbering.receipt').str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
            $payment->saveQuietly();
        });
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(Staff::class, 'recorded_by');
    }

    public function methodLabel(): string
    {
        return self::METHODS[$this->method] ?? $this->method;
    }

    /** Total paid on the purchase up to and including this payment. */
    public function cumulativePaid(): float
    {
        return (float) Payment::where('purchase_id', $this->purchase_id)
            ->where(fn ($q) => $q->where('payment_date', '<', $this->payment_date)
                ->orWhere(fn ($q) => $q->where('payment_date', $this->payment_date)->where('id', '<=', $this->id)))
            ->sum('amount');
    }

    public function verifyUrl(): string
    {
        return route('erp.verify.receipt', $this->verify_token);
    }
}

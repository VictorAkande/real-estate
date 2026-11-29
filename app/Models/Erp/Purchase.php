<?php

namespace App\Models\Erp;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A client's purchase of land or a building in an estate, paid in instalments
 * over plan_months starting from start_date.
 */
class Purchase extends Model
{
    protected $table = 'erp_purchases';

    protected $fillable = [
        'client_id',
        'estate_id',
        'property_type',
        'total_amount',
        'plan_months',
        'start_date',
        'marketer_id',
        'status',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'plan_months' => 'integer',
            'start_date' => 'date',
            'allocated_at' => 'datetime',
        ];
    }

    public const PROPERTY_TYPES = [
        'land' => 'Land only',
        'building' => 'Land with building',
    ];

    protected static function booted(): void
    {
        static::created(function (Purchase $purchase) {
            $purchase->reference = config('erp.numbering.purchase').str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT);
            $purchase->saveQuietly();
        });
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function estate()
    {
        return $this->belongsTo(Estate::class);
    }

    public function plot()
    {
        return $this->belongsTo(Plot::class);
    }

    public function marketer()
    {
        return $this->belongsTo(Staff::class, 'marketer_id');
    }

    public function allocatedBy()
    {
        return $this->belongsTo(Staff::class, 'allocated_by');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->orderBy('payment_date')->orderBy('id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class)->latest();
    }

    public function scopeNotCancelled($query)
    {
        return $query->where('status', '!=', 'cancelled');
    }

    // ---- Money -------------------------------------------------------------

    public function amountPaid(): float
    {
        if (array_key_exists('payments_sum_amount', $this->attributes)) {
            return (float) $this->attributes['payments_sum_amount'];
        }

        return (float) $this->payments()->sum('amount');
    }

    public function balance(): float
    {
        return max(0, round((float) $this->total_amount - $this->amountPaid(), 2));
    }

    public function isFullyPaid(): bool
    {
        return $this->balance() <= 0;
    }

    public function dueDate(): Carbon
    {
        return $this->start_date->copy()->addMonthsNoOverflow(max(1, $this->plan_months));
    }

    public function monthlyInstalment(): float
    {
        return round((float) $this->total_amount / max(1, $this->plan_months), 2);
    }

    /**
     * How much the client should have paid by the given date, if they keep to
     * equal monthly instalments. The first instalment is due on the start date,
     * and an instalment counts as owed once its due date has passed.
     */
    public function expectedPaidBy(?CarbonInterface $date = null): float
    {
        $cutoff = ($date ?? now())->copy()->startOfDay();
        $expected = 0;

        foreach ($this->schedule(withPayments: false) as $row) {
            if ($row['due_date']->lt($cutoff)) {
                $expected = $row['cumulative'];
            }
        }

        return (float) $expected;
    }

    /** Amount the client is behind the instalment plan today. */
    public function arrears(): float
    {
        return max(0, round($this->expectedPaidBy() - $this->amountPaid(), 2));
    }

    public function isDefaulter(): bool
    {
        return $this->status !== 'cancelled' && $this->arrears() > 0;
    }

    /**
     * Instalment schedule rows: due date, amount due, cumulative due, and
     * whether payments so far cover it.
     */
    public function schedule(bool $withPayments = true): array
    {
        $rows = [];
        $paid = $withPayments ? $this->amountPaid() : 0;
        $cumulative = 0;

        for ($i = 0; $i < $this->plan_months; $i++) {
            // Work from cumulative totals so instalments add up exactly to the price.
            $previous = $cumulative;
            $cumulative = round((float) $this->total_amount * ($i + 1) / $this->plan_months, 2);
            $due = $this->start_date->copy()->addMonthsNoOverflow($i);

            $rows[] = [
                'number' => $i + 1,
                'due_date' => $due,
                'amount' => round($cumulative - $previous, 2),
                'cumulative' => $cumulative,
                'covered' => $withPayments && $paid >= $cumulative,
                'overdue' => $withPayments && $paid < $cumulative && $due->lt(now()->startOfDay()),
            ];
        }

        return $rows;
    }

    // ---- Documents ---------------------------------------------------------

    /**
     * Returns null when the document may be generated, or the reason it can't.
     */
    public function documentBlocker(string $type): ?string
    {
        if ($this->status === 'cancelled') {
            return 'This purchase has been cancelled.';
        }

        return match ($type) {
            'offer_letter' => null,
            'allocation_letter' => match (true) {
                ! $this->plot_id => 'Allocate a plot first.',
                ! $this->isFullyPaid() => 'The client must complete payment first.',
                default => null,
            },
            'deed_of_assignment' => match (true) {
                $this->property_type !== 'building' => 'A Deed of Assignment is for land with a building. Use the Land Agreement for land only.',
                ! $this->isFullyPaid() => 'The client must complete payment first.',
                default => null,
            },
            'land_agreement' => match (true) {
                $this->property_type !== 'land' => 'A Land Agreement is for land only. Use the Deed of Assignment for land with a building.',
                ! $this->isFullyPaid() => 'The client must complete payment first.',
                default => null,
            },
            default => 'Unknown document type.',
        };
    }
}

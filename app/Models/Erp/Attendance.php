<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;

class Attendance extends Model
{
    protected $table = 'erp_attendances';

    protected $fillable = [
        'staff_id',
        'date',
        'clock_in_at',
        'clock_out_at',
        'clock_in_via',
        'clock_out_via',
        'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'clock_in_at' => 'datetime',
            'clock_out_at' => 'datetime',
        ];
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }

    /** Today's date in the ERP's time zone, as Y-m-d. */
    public static function today(): string
    {
        return now(config('erp.timezone'))->toDateString();
    }

    /** A UTC timestamp shown in the ERP's time zone. */
    public static function local(?Carbon $time): ?Carbon
    {
        return $time?->copy()->timezone(config('erp.timezone'));
    }

    public function clockInLocal(): Carbon
    {
        return self::local($this->clock_in_at);
    }

    public function clockOutLocal(): ?Carbon
    {
        return self::local($this->clock_out_at);
    }

    public function isLate(): bool
    {
        return $this->clockInLocal()->format('H:i') > config('erp.late_after');
    }

    public function hoursWorked(): ?float
    {
        return $this->clock_out_at ? round($this->clock_in_at->diffInMinutes($this->clock_out_at) / 60, 1) : null;
    }

    /**
     * Clock a staff member in, or out if already in today. Returns the
     * attendance row and what happened ("in", "out" or "done").
     */
    public static function toggle(Staff $staff, string $via, ?string $ip = null): array
    {
        $today = self::today();
        $row = self::where('staff_id', $staff->id)->whereDate('date', $today)->first();

        if (! $row) {
            try {
                $row = self::create([
                    'staff_id' => $staff->id,
                    'date' => $today,
                    'clock_in_at' => now(),
                    'clock_in_via' => $via,
                    'ip_address' => $ip,
                ]);

                return [$row, 'in'];
            } catch (UniqueConstraintViolationException) {
                // A double click signed them in a moment ago; treat it as the same sign-in.
                return [self::where('staff_id', $staff->id)->whereDate('date', $today)->first(), 'in'];
            }
        }

        if (! $row->clock_out_at) {
            $row->update(['clock_out_at' => now(), 'clock_out_via' => $via]);

            return [$row, 'out'];
        }

        return [$row, 'done'];
    }
}

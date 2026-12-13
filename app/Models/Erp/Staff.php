<?php

namespace App\Models\Erp;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Staff extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'erp_staff';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'password',
        'must_change_password',
        'is_active',
        'job_title',
        'department',
        'date_employed',
        'address',
        'next_of_kin_name',
        'next_of_kin_phone',
        'license_number',
        'license_expiry',
        'vehicle',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'date_employed' => 'date',
            'license_expiry' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::created(function (Staff $staff) {
            $staff->staff_no = config('erp.numbering.staff').str_pad((string) $staff->id, 4, '0', STR_PAD_LEFT);
            $staff->saveQuietly();
        });
    }

    protected static function newFactory()
    {
        return \Database\Factories\Erp\StaffFactory::new();
    }

    public static function roles(): array
    {
        return config('erp.roles');
    }

    public function roleLabel(): string
    {
        return self::roles()[$this->role] ?? ucfirst($this->role);
    }

    public function isMd(): bool
    {
        return $this->role === 'md';
    }

    /**
     * Whether this staff member may use an ERP feature (see config/erp.php).
     * The Managing Director is the superuser and may use every feature.
     */
    public function allows(string $ability): bool
    {
        if ($this->isMd()) {
            return true;
        }

        return in_array($this->role, config('erp.permissions')[$ability] ?? [], true);
    }

    /** Whether this role clocks in/out and submits weekly reports. */
    public function takesAttendance(): bool
    {
        return in_array($this->role, config('erp.attendance_roles'), true);
    }

    public function salesAsMarketer()
    {
        return $this->hasMany(Purchase::class, 'marketer_id');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class)->latest('date');
    }

    public function todaysAttendance(): ?Attendance
    {
        return $this->hasOne(Attendance::class)->whereDate('date', Attendance::today())->first();
    }

    public function supervisedSites()
    {
        return $this->hasMany(Site::class, 'supervisor_id');
    }

    public function weeklyReports()
    {
        return $this->hasMany(StaffReport::class)->latest('week_start');
    }

    public function queries()
    {
        return $this->hasMany(StaffQuery::class)->latest();
    }

    public function licenseExpiresSoon(): bool
    {
        return $this->license_expiry !== null && $this->license_expiry->lte(now()->addDays(30));
    }
}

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
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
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

    public function salesAsMarketer()
    {
        return $this->hasMany(Purchase::class, 'marketer_id');
    }
}

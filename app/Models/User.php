<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    public const ROLES = ['kontributor' => 'Kontributor', 'editor' => 'Editor', 'layouter' => 'Layouter', 'admin' => 'Admin'];

    /** Peran yang ikut absen. */
    public const ABSEN = ['kontributor', 'layouter'];

    protected $fillable = ['name', 'email', 'password', 'roles', 'work_days', 'start_date', 'active', 'android_only'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'roles' => 'array', 'work_days' => 'array', 'start_date' => 'date', 'active' => 'boolean', 'android_only' => 'boolean'];
    }

    public function rubrics() { return $this->belongsToMany(Rubric::class)->orderBy('page_from'); }
    public function articles() { return $this->hasMany(Article::class); }
    public function attendances() { return $this->hasMany(Attendance::class); }
    public function leaves() { return $this->hasMany(Leave::class); }
    public function notifs() { return $this->hasMany(Notif::class); }

    public function has(string ...$roles): bool { return (bool) array_intersect($roles, $this->roles ?? []); }

    public function ikutAbsen(): bool { return $this->has(...self::ABSEN); }

    public function rolesText(): string
    {
        return implode(', ', array_map(fn ($r) => self::ROLES[$r] ?? $r, $this->roles ?? []));
    }

    public function initials(): string
    {
        return mb_strtoupper(collect(preg_split('/\s+/', trim($this->name)))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
    }

    /** Target yang berlaku pada bulan 'Y-m'. */
    public function target(string $month): Target
    {
        return Target::where('user_id', $this->id)->where('month', '<=', $month)->orderByDesc('month')->first()
            ?? new Target(['user_id' => $this->id, 'month' => $month, 'amount' => 0, 'reserve' => 0]);
    }

    public static function withRole(string $role)
    {
        return static::where('active', true)->whereJsonContains('roles', $role)->orderBy('name')->get();
    }
}

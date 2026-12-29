<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['old' => 'array', 'new' => 'array'];

    public function user() { return $this->belongsTo(User::class); }

    public static function catat(string $action, ?array $old = null, ?array $new = null, ?string $reason = null): void
    {
        static::create(['user_id' => auth()->id(), 'action' => $action, 'old' => $old, 'new' => $new, 'reason' => $reason]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    protected $fillable = [
        'user_id', 'action', 'target_type', 'target_id', 'ip_address',
    ];

    public static function record(?string $userId, string $action, ?string $targetType = null, ?int $targetId = null): void
    {
        static::create([
            'user_id' => $userId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip_address' => request()->ip(),
        ]);
    }
}

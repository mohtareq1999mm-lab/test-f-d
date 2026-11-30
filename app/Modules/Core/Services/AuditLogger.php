<?php

namespace App\Modules\Core\Services;

use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\User;
use App\Modules\Core\Repositories\Contracts\AuditLogRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class AuditLogger
{
    public function __construct(private readonly AuditLogRepository $logs) {}

    /**
     * @param  Model|class-string  $target
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function record(string $action, Model|string $target, array $oldValues = [], array $newValues = [], ?User $actor = null): AuditLog
    {
        return $this->logs->create([
            'actor_id' => $actor?->getKey() ?? auth('api')->id(),
            'action' => $action,
            'target_type' => $target instanceof Model ? $target::class : $target,
            'target_id' => $target instanceof Model ? (string) $target->getKey() : null,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip' => request()->ip(),
            'user_agent' => Str::limit((string) request()->userAgent(), 250, ''),
            'created_at' => now(),
        ]);
    }
}

<?php

namespace App\Modules\Accounts\Models;

use App\Modules\Accounts\Domain\Enums\GrantStatus;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One run of the Admin's renew button: it reset the free places of every user
 * registered at that moment, and says how far it got.
 */
class FreeGrant extends Model
{
    protected $fillable = [
        'granted_by', 'status', 'total_users', 'granted_count', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => GrantStatus::class,
            'total_users' => 'integer',
            'granted_count' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function isFinished(): bool
    {
        return $this->status === GrantStatus::Completed;
    }
}

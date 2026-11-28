<?php

namespace App\Models;

use App\Enums\GrantStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One run of the Admin's grant button: which package went to every registered
 * user, who pressed it, and how far the chunked run got.
 */
class PackageGrant extends Model
{
    protected $fillable = [
        'package_id', 'granted_by', 'status', 'total_users', 'granted_count',
        'started_at', 'finished_at',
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

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class, 'grant_id');
    }

    public function isFinished(): bool
    {
        return $this->status === GrantStatus::Completed;
    }
}

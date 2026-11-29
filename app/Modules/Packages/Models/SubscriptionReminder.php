<?php

namespace App\Modules\Packages\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The record that a milestone reminder went out. Its unique key is what keeps a
 * second run of the job silent.
 */
class SubscriptionReminder extends Model
{
    public const MILESTONE_WEEK = 'd7';

    public const MILESTONE_DAY = 'd1';

    public const MILESTONE_ENDED = 'ended';

    protected $fillable = ['subscription_id', 'milestone', 'sent_at'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime'];
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }
}

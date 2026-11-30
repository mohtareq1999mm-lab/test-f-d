<?php

namespace App\Modules\Reviews\Models;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use App\Modules\Reviews\Domain\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A visitor's stars for an ad, and optionally for the advertiser. Only approved
 * reviews count towards any average.
 */
class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'ad_id', 'user_id', 'ad_rating', 'advertiser_rating', 'comment', 'status',
        'rejection_reason', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'ad_rating' => 'integer',
            'advertiser_rating' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === ReviewStatus::Pending;
    }
}

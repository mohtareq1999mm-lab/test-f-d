<?php

namespace App\Modules\Analytics\Models;

use App\Modules\Ads\Models\Ad;
use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One visitor on one ad. Created the first time the visitor opens the ad, and
 * only the views counter moves after that.
 */
class AdVisit extends Model
{
    protected $fillable = ['ad_id', 'user_id', 'visitor_key', 'views', 'first_seen_at', 'last_seen_at'];

    protected function casts(): array
    {
        return [
            'views' => 'integer',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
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
}

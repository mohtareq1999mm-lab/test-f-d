<?php

namespace App\Modules\Ads\Models;

use App\Modules\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A visitor showing the number, opening WhatsApp, or pressing call. Kept apart
 * per type so the three numbers mean different things.
 */
class AdContactEvent extends Model
{
    public const TYPE_REVEAL = 'reveal';

    public const TYPE_WHATSAPP = 'whatsapp';

    public const TYPE_CALL = 'call';

    protected $fillable = ['ad_id', 'user_id', 'type'];

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

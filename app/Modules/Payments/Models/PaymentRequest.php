<?php

namespace App\Modules\Payments\Models;

use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Package;
use App\Modules\Packages\Models\Subscription;
use App\Modules\Payments\Domain\Enums\PaymentRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A request to buy a package: the user paid outside the platform and uploaded
 * the proof. The Admin's approval turns it into a subscription and an invoice.
 */
class PaymentRequest extends Model implements HasMedia
{
    use InteractsWithMedia;

    /**
     * The payment proof is private: only the owner and someone with the
     * payments permission can read it, so it never sits on the public disk.
     */
    public const COLLECTION_PROOF = 'proof';

    protected $fillable = [
        'user_id', 'package_id', 'payment_method_id', 'package_name', 'price',
        'discount_amount', 'total_amount', 'coupon_code', 'coupon_reference',
        'status', 'note', 'rejection_reason', 'reviewed_by', 'reviewed_at',
        'subscription_id', 'invoice_id',
    ];

    protected function casts(): array
    {
        return [
            'package_name' => 'array',
            'price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'status' => PaymentRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PaymentRequestStatus::Pending);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    /**
     * The proof file, or null when the request carries none yet.
     */
    public function proof(): ?Media
    {
        return $this->getMedia(self::COLLECTION_PROOF)->first();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION_PROOF)
            ->useDisk('local')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf']);
    }
}

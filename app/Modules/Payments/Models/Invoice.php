<?php

namespace App\Modules\Payments\Models;

use App\Modules\Core\Models\User;
use App\Modules\Packages\Models\Subscription;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * The record of one payment. Every value here was copied when the invoice was
 * issued, so the package can change its price tomorrow and this stays true.
 */
class Invoice extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const COLLECTION_PDF = 'pdf';

    protected $fillable = [
        'number', 'user_id', 'payment_request_id', 'subscription_id', 'package_name',
        'user_name', 'user_email', 'price', 'discount_amount', 'total_amount',
        'currency', 'coupon_code', 'issued_at',
    ];

    protected function casts(): array
    {
        return [
            'package_name' => 'array',
            'price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'issued_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentRequest(): BelongsTo
    {
        return $this->belongsTo(PaymentRequest::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    public function hasDiscount(): bool
    {
        return (float) $this->discount_amount > 0.0;
    }

    public function packageName(?string $locale = null): string
    {
        $name = $this->package_name ?? [];
        $locale ??= app()->getLocale();

        return (string) ($name[$locale] ?? $name['ar'] ?? $name['en'] ?? '');
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::COLLECTION_PDF)
            ->useDisk('local')
            ->singleFile()
            ->acceptsMimeTypes(['application/pdf']);
    }
}

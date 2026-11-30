<?php

namespace App\Modules\Payments\Models;

use App\Modules\Payments\Domain\Enums\PaymentMethodType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A way to pay: a name, instructions and an account number the Admin keeps up
 * to date. Disabling one takes it out of the purchase flow without losing it.
 */
class PaymentMethod extends Model
{
    protected $fillable = [
        'name', 'instructions', 'account_number', 'type', 'is_enabled', 'position',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'instructions' => 'array',
            'type' => PaymentMethodType::class,
            'is_enabled' => 'boolean',
            'position' => 'integer',
        ];
    }

    public function scopeEnabled(Builder $query): Builder
    {
        return $query->where('is_enabled', true);
    }
}

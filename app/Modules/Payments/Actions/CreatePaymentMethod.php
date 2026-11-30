<?php

namespace App\Modules\Payments\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Payments\Domain\Enums\PaymentMethodType;
use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class CreatePaymentMethod
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    public function execute(array $data, User $admin): PaymentMethod
    {
        return DB::transaction(function () use ($data, $admin) {
            $method = PaymentMethod::create([
                'name' => $data['name'],
                'instructions' => $data['instructions'] ?? null,
                'account_number' => $data['account_number'],
                'type' => PaymentMethodType::tryFrom((string) ($data['type'] ?? '')) ?? PaymentMethodType::Manual,
                'is_enabled' => (bool) ($data['is_enabled'] ?? true),
                'position' => $data['position'] ?? (int) PaymentMethod::query()->max('position') + 1,
            ]);

            $this->audit->record('payment_method.created', $method, [], [
                'type' => $method->type->value,
                'is_enabled' => $method->is_enabled,
            ], $admin);

            return $method->refresh();
        });
    }
}

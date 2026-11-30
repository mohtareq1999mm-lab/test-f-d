<?php

namespace App\Modules\Payments\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Payments\Domain\Enums\PaymentMethodType;
use App\Modules\Payments\Models\PaymentMethod;
use Illuminate\Support\Facades\DB;

/**
 * The Admin's payment methods: what a user sees when he is about to pay, and
 * what he is told to do with the money.
 */
class PaymentMethodService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): PaymentMethod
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

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PaymentMethod $method, array $data, User $admin): PaymentMethod
    {
        $old = [
            'account_number' => $method->account_number,
            'is_enabled' => $method->is_enabled,
            'name' => $method->name,
        ];

        return DB::transaction(function () use ($method, $data, $admin, $old) {
            $method->fill(collect($data)->only([
                'name', 'instructions', 'account_number', 'is_enabled', 'position',
            ])->all());

            $method->save();

            $this->audit->record('payment_method.updated', $method, $old, [
                'account_number' => $method->account_number,
                'is_enabled' => $method->is_enabled,
                'name' => $method->name,
            ], $admin);

            return $method->refresh();
        });
    }
}

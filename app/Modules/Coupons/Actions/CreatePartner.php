<?php

namespace App\Modules\Coupons\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Coupons\Models\Partner;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class CreatePartner
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Slug $slug,
    ) {}

    public function execute(array $data, User $admin): Partner
    {
        return DB::transaction(function () use ($data, $admin) {
            $partner = Partner::create([
                'name' => $data['name'],
                'slug' => $this->slug->execute($data['name']),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'note' => $data['note'] ?? null,
            ]);

            $this->audit->record('partner.created', $partner, [], [
                'name' => $partner->name,
                'is_active' => $partner->is_active,
            ], $admin);

            return $partner->refresh();
        });
    }
}

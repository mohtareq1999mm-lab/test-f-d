<?php

namespace App\Modules\Coupons\Actions;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Coupons\Models\Partner;
use Illuminate\Support\Facades\DB;

/**
 * @param  array<string, mixed>  $data
 */
class UpdatePartner
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Slug $slug,
    ) {}

    public function execute(Partner $partner, array $data, User $admin): Partner
    {
        $old = ['name' => $partner->name, 'is_active' => $partner->is_active];

        return DB::transaction(function () use ($partner, $data, $admin, $old) {
            $partner->fill(collect($data)->only(['name', 'is_active', 'note'])->all());

            if (isset($data['name'])) {
                $partner->slug = $this->slug->execute($data['name']);
            }

            $partner->save();

            $this->audit->record('partner.updated', $partner, $old, [
                'name' => $partner->name,
                'is_active' => $partner->is_active,
            ], $admin);

            return $partner->refresh();
        });
    }
}

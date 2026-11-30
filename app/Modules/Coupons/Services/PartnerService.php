<?php

namespace App\Modules\Coupons\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Coupons\Actions\CreatePartner;
use App\Modules\Coupons\Actions\Slug;
use App\Modules\Coupons\Actions\UpdatePartner;
use App\Modules\Coupons\Models\Partner;

/**
 * Partners are the businesses the platform made a coupon deal with. They have
 * no login; the Admin keeps them so the codes can be grouped and reported.
 */
class PartnerService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly Slug $slug,
        private readonly CreatePartner $createPartner,
        private readonly UpdatePartner $updatePartner,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): Partner
    {
        return $this->createPartner->execute($data, $admin);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Partner $partner, array $data, User $admin): Partner
    {
        return $this->updatePartner->execute($partner, $data, $admin);
    }

    /**
     * @param  array<string, mixed>  $name
     */
    private function slug(array $name): string
    {
        return $this->slug->execute($name);
    }
}

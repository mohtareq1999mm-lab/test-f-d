<?php

namespace App\Modules\Coupons\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Coupons\Models\Partner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Partners are the businesses the platform made a coupon deal with. They have
 * no login; the Admin keeps them so the codes can be grouped and reported.
 */
class PartnerService
{
    public function __construct(private readonly AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $admin): Partner
    {
        return DB::transaction(function () use ($data, $admin) {
            $partner = Partner::create([
                'name' => $data['name'],
                'slug' => $this->slug($data['name']),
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

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Partner $partner, array $data, User $admin): Partner
    {
        $old = ['name' => $partner->name, 'is_active' => $partner->is_active];

        return DB::transaction(function () use ($partner, $data, $admin, $old) {
            $partner->fill(collect($data)->only(['name', 'is_active', 'note'])->all());

            if (isset($data['name'])) {
                $partner->slug = $this->slug($data['name']);
            }

            $partner->save();

            $this->audit->record('partner.updated', $partner, $old, [
                'name' => $partner->name,
                'is_active' => $partner->is_active,
            ], $admin);

            return $partner->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $name
     */
    private function slug(array $name): string
    {
        $base = Str::slug((string) ($name['en'] ?? $name['ar'] ?? 'partner'));

        if ($base === '') {
            $base = 'partner';
        }

        $slug = $base;
        $suffix = 1;

        while (Partner::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$suffix);
        }

        return $slug;
    }
}

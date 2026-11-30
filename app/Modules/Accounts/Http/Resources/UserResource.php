<?php

namespace App\Modules\Accounts\Http\Resources;

use App\Modules\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'mobile' => $this->mobile,
            'area' => $this->area,
            'location_id' => $this->location_id,
            'status' => $this->status->value,
            'locale' => $this->locale,
            'direction' => config(
                'core.directions.'.($this->locale ?? config('core.default_locale')),
                'ltr',
            ),
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'terms_version' => $this->terms_version,
            'terms_accepted_at' => $this->terms_accepted_at?->toIso8601String(),
            'needs_profile_details' => $this->needsProfileDetails(),
            // The web client decides which admin areas to show from these, and
            // the API still checks every one of them on its own.
            'roles' => $this->whenLoaded('roles', fn () => $this->roles->pluck('name')->values()->all()),
            'permissions' => $this->whenLoaded('roles', fn () => $this->getAllPermissions()->pluck('name')->unique()->values()->all()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

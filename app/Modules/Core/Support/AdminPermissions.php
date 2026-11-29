<?php

namespace App\Modules\Core\Support;

/**
 * One permission per admin area, so a role can be built from the areas a
 * person actually works in. The backend checks these on every admin request;
 * hiding a screen is never the control.
 */
final class AdminPermissions
{
    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            'ads.manage' => 'Review, edit, suspend and move ads',
            'payments.manage' => 'Approve or reject payment requests and issue invoices',
            'packages.manage' => 'Create packages, prices and durations',
            'coupons.manage' => 'Manage partners and coupon batches',
            'placement.manage' => 'Control the category-top queue, home sections and overrides',
            'content.manage' => 'Edit categories, fields, static pages and home content',
            'settings.manage' => 'Change platform settings',
            'users.manage' => 'Suspend users and change their roles',
            'roles.manage' => 'Create roles and decide what each one may do',
            'audit.view' => 'Read the audit log',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function names(): array
    {
        return array_keys(self::all());
    }
}

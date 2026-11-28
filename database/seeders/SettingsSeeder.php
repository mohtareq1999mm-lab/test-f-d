<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    /**
     * @return array<int, array{key: string, value: mixed, type: string, group: string}>
     */
    public static function defaults(): array
    {
        return [
            ['key' => 'placement.category_top_hours', 'value' => 24, 'type' => 'integer', 'group' => 'placement'],
            ['key' => 'content.media_max_images', 'value' => 10, 'type' => 'integer', 'group' => 'content'],
            ['key' => 'content.media_max_video_mb', 'value' => 50, 'type' => 'integer', 'group' => 'content'],
            ['key' => 'content.media_max_image_kb', 'value' => 5120, 'type' => 'integer', 'group' => 'content'],
            ['key' => 'payments.invoice_signature_path', 'value' => null, 'type' => 'string', 'group' => 'payments'],
            ['key' => 'packages.free_ad_quota', 'value' => 5, 'type' => 'integer', 'group' => 'packages'],
            ['key' => 'packages.free_ad_days', 'value' => 30, 'type' => 'integer', 'group' => 'packages'],
            ['key' => 'packages.free_ads_renew_monthly', 'value' => true, 'type' => 'boolean', 'group' => 'packages'],
            ['key' => 'general.currency', 'value' => 'EGP', 'type' => 'string', 'group' => 'general'],
        ];
    }

    public function run(): void
    {
        foreach (self::defaults() as $default) {
            $setting = Setting::firstOrNew(['key' => $default['key']]);
            $setting->type = $default['type'];
            $setting->group = $default['group'];

            if (! $setting->exists) {
                $setting->storeTypedValue($default['value']);
            }

            $setting->save();
        }
    }
}

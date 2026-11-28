<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The free allowance is a package with a price of zero, so the Admin edits
     * its numbers in the same screen as every other package and the platform
     * has one place that says how many free ads exist and for how long.
     */
    public function up(): void
    {
        if (DB::table('packages')->where('is_free', true)->exists()) {
            return;
        }

        $quota = max(1, (int) $this->setting('packages.free_ad_quota', 5));
        $days = max(1, (int) $this->setting('packages.free_ad_days', 30));

        $now = now();

        $id = DB::table('packages')->insertGetId([
            'name' => json_encode(['ar' => 'الباقة المجانية', 'en' => 'Free'], JSON_UNESCAPED_UNICODE),
            'slug' => 'free',
            'price' => 0,
            'ads_count' => $quota,
            'period_days' => $days,
            'home_ads_count' => 0,
            'top_of_category' => false,
            'related_ads' => false,
            'is_active' => true,
            'is_free' => true,
            'position' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $maxImages = max(1, (int) $this->setting('content.media_max_images', 10));
        $maxImageKb = max(1, (int) $this->setting('content.media_max_image_kb', 5120));
        $maxVideoMb = max(1, (int) $this->setting('content.media_max_video_mb', 50));

        foreach (range(1, $quota) as $position) {
            DB::table('package_slots')->insert([
                'package_id' => $id,
                'position' => $position,
                'max_images' => $maxImages,
                'max_image_kb' => $maxImageKb,
                'max_video_files' => 1,
                'max_video_kb' => $maxVideoMb * 1024,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('packages')->where('is_free', true)->delete();
    }

    private function setting(string $key, mixed $default): mixed
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        $value = DB::table('settings')->where('key', $key)->value('value');

        return $value ?? $default;
    }
};

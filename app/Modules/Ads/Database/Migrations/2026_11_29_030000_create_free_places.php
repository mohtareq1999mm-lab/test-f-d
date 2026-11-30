<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The free ads are their own thing, not a package: the Admin sets how many
     * there are, how long each runs, where they appear, and the media limits of
     * each place. This table is one row per free place.
     */
    public function up(): void
    {
        Schema::create('free_places', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('position')->unique();
            $table->unsignedInteger('max_images')->default(10);
            $table->unsignedInteger('max_image_kb')->default(5120);
            $table->unsignedInteger('max_video_files')->default(1);
            $table->unsignedInteger('max_video_kb')->default(51200);
            $table->timestamps();
        });

        Schema::table('ads', function (Blueprint $table) {
            // Which free place the ad took, so its media limits stay the ones
            // it was built under even if the Admin changes them later.
            $table->foreignId('free_place_id')->nullable()->after('package_slot_id')
                ->constrained('free_places')->nullOnDelete();
        });

        $count = max(1, (int) $this->setting('free.ads_count', $this->setting('packages.free_ad_quota', 5)));

        $now = now();

        foreach (range(1, $count) as $position) {
            DB::table('free_places')->insert([
                'position' => $position,
                'max_images' => max(1, (int) $this->setting('content.media_max_images', 10)),
                'max_image_kb' => max(1, (int) $this->setting('content.media_max_image_kb', 5120)),
                'max_video_files' => 1,
                'max_video_kb' => max(1, (int) $this->setting('content.media_max_video_mb', 50)) * 1024,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('free_place_id');
        });

        Schema::dropIfExists('free_places');
    }

    private function setting(string $key, mixed $default): mixed
    {
        if (! Schema::hasTable('settings')) {
            return $default;
        }

        return DB::table('settings')->where('key', $key)->value('value') ?? $default;
    }
};

<?php

namespace App\Modules\Accounts\Services;

use App\Modules\Accounts\Models\FreePlace;
use App\Modules\Accounts\Repositories\Contracts\FreePlaceRepository;
use App\Modules\Ads\Support\MediaLimits;
use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\SettingService;
use Illuminate\Support\Facades\DB;

/**
 * The Admin's free allowance screen: how many free ads there are, how long each
 * runs, where they appear, and the media limits of each place.
 */
class FreeAllowanceService
{
    /** The settings the screen owns, with the value a fresh platform starts at. */
    public const DEFAULTS = [
        'free.ads_count' => 5,
        'free.duration_days' => 30,
        'free.renews_monthly' => true,
        'free.auto_grant' => false,
        'free.home_ads_count' => 0,
        'free.top_of_category' => false,
        'free.related_ads' => false,
    ];

    public function __construct(
        private readonly SettingService $settings,
        private readonly AuditLogger $audit,
        private readonly FreePlaceRepository $places,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $values = [];

        foreach (self::DEFAULTS as $key => $default) {
            $values[substr($key, strlen('free.'))] = $this->settings->get($key, $default);
        }

        return $values;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function places(): array
    {
        return $this->places->ordered()->map(fn (FreePlace $place) => [
            'id' => $place->getKey(),
            'position' => $place->position,
            'max_images' => $place->max_images,
            'max_image_kb' => $place->max_image_kb,
            'max_video_files' => $place->max_video_files,
            'max_video_kb' => $place->max_video_kb,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, User $admin): void
    {
        $old = $this->settings();

        DB::transaction(function () use ($data, $admin, $old): void {
            foreach (['duration_days', 'renews_monthly', 'auto_grant', 'home_ads_count', 'top_of_category', 'related_ads'] as $key) {
                if (array_key_exists($key, $data)) {
                    $this->settings->set('free.'.$key, $data[$key]);
                }
            }

            if (array_key_exists('ads_count', $data)) {
                $this->settings->set('free.ads_count', (int) $data['ads_count']);
                $this->syncPlaces((int) $data['ads_count']);
            }

            if (array_key_exists('places', $data)) {
                $this->updatePlaces($data['places']);
            }

            $this->audit->record('free_allowance.updated', User::class, $old, $this->settings(), $admin);
        });
    }

    /**
     * One place per free ad: adding gives a new place the platform defaults,
     * removing takes the last ones away. The places that stay keep their own
     * media limits.
     */
    public function syncPlaces(int $count): void
    {
        $count = max(1, $count);
        $existing = $this->places->ordered()->keyBy('position');
        $limits = MediaLimits::fromSettings($this->settings);

        foreach (range(1, $count) as $position) {
            if ($existing->has($position)) {
                continue;
            }

            $this->places->create([
                'position' => $position,
                'max_images' => $limits->maxImages,
                'max_image_kb' => $limits->maxImageKb,
                'max_video_files' => $limits->maxVideoFiles,
                'max_video_kb' => $limits->maxVideoKb,
            ]);
        }

        $this->places->deleteAfter($count);
    }

    /**
     * @param  array<int, array<string, mixed>>  $places
     */
    private function updatePlaces(array $places): void
    {
        foreach ($places as $row) {
            $place = $this->places->find($row['id'] ?? null);

            if ($place === null) {
                continue;
            }

            $place->fill(collect($row)->only([
                'max_images', 'max_image_kb', 'max_video_files', 'max_video_kb',
            ])->all())->save();
        }
    }
}

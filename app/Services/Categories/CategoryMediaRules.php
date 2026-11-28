<?php

namespace App\Services\Categories;

use App\Models\Category;
use App\Models\CategoryField;
use App\Services\Settings\SettingService;
use App\Support\Categories\CategoryFieldResolver;

/**
 * The upload rules of a category, built from the limits the Admin set on its
 * media fields. The web client shows the same numbers before a file is picked,
 * and the ad form validates against them in Epic 3, so a limit is written once
 * and enforced in one place.
 */
class CategoryMediaRules
{
    /** @var array<int, string> */
    public const IMAGE_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** @var array<int, string> */
    public const VIDEO_MIMES = ['mp4', 'mov', 'webm', 'm4v'];

    public function __construct(
        private readonly CategoryFieldResolver $resolver,
        private readonly SettingService $settings,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public function forCategory(Category $category): array
    {
        $rules = [];

        foreach ($this->resolver->forCategory($category) as $field) {
            if (! $this->isMedia($field)) {
                continue;
            }

            $rules = array_merge($rules, $this->forField($field));
        }

        return $rules;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function forField(CategoryField $field): array
    {
        $rules = [
            $field->key => ['array', 'max:'.$this->maxFiles($field)],
            $field->key.'.*' => ['file', 'mimes:'.implode(',', $this->mimes($field)), 'max:'.$this->maxSizeKb($field)],
        ];

        // A video can be uploaded, linked, or both; a category that turned links
        // off refuses the link key instead of silently ignoring it.
        if ($this->isVideo($field)) {
            $rules[$field->key.'_link'] = $field->allows_link
                ? ['nullable', 'url:http,https']
                : ['prohibited'];
        }

        return $rules;
    }

    public function maxFiles(CategoryField $field): int
    {
        if ($field->max_files !== null) {
            return $field->max_files;
        }

        return $this->isVideo($field) ? 1 : (int) $this->settings->get('content.media_max_images', 10);
    }

    public function maxSizeKb(CategoryField $field): int
    {
        if ($field->max_size_kb !== null) {
            return $field->max_size_kb;
        }

        return $this->isVideo($field)
            ? (int) $this->settings->get('content.media_max_video_mb', 50) * 1024
            : (int) $this->settings->get('content.media_max_image_kb', 5120);
    }

    /**
     * @return array<int, string>
     */
    public function mimes(CategoryField $field): array
    {
        return $this->isVideo($field) ? self::VIDEO_MIMES : self::IMAGE_MIMES;
    }

    private function isMedia(CategoryField $field): bool
    {
        return in_array($this->typeKey($field), ['images', 'video'], true);
    }

    private function isVideo(CategoryField $field): bool
    {
        return $this->typeKey($field) === 'video';
    }

    private function typeKey(CategoryField $field): ?string
    {
        return $field->relationLoaded('fieldType')
            ? $field->fieldType?->key
            : $field->fieldType()->value('key');
    }
}

<?php

namespace App\Modules\Catalog\Services;

use App\Modules\Ads\Support\MediaLimits;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryField;
use App\Modules\Catalog\Support\CategoryFieldResolver;

/**
 * The upload rules of a category, built from the limits the ad carries. The
 * category decides which media fields the ad asks for and whether a video can
 * be linked; how many files and how large they may be comes from the ad's slot
 * inside the package, so the same category allows more or fewer files depending
 * on what the seller bought.
 */
class CategoryMediaRules
{
    /** @var array<int, string> */
    public const IMAGE_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /** @var array<int, string> */
    public const VIDEO_MIMES = ['mp4', 'mov', 'webm', 'm4v'];

    public function __construct(private readonly CategoryFieldResolver $resolver) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public function forCategory(Category $category, MediaLimits $limits): array
    {
        $rules = [];

        foreach ($this->resolver->forCategory($category) as $field) {
            if (! $this->isMedia($field)) {
                continue;
            }

            $rules = array_merge($rules, $this->forField($field, $limits));
        }

        return $rules;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function forField(CategoryField $field, MediaLimits $limits): array
    {
        $typeKey = $this->typeKey($field) ?? 'images';

        $rules = [
            $field->key => ['array', 'max:'.$limits->maxFilesFor($typeKey)],
            $field->key.'.*' => [
                'file',
                'mimes:'.implode(',', $this->mimes($field)),
                'max:'.$limits->maxSizeKbFor($typeKey),
            ],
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

<?php

namespace App\Modules\Ads\Actions;

use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use App\Modules\Ads\Models\AdFieldValue;
use App\Modules\Ads\Services\AdFieldValidator;
use App\Modules\Ads\Support\AdSlug;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Support\CategoryFieldResolver;
use App\Modules\Search\Support\ArabicText;
use Illuminate\Http\UploadedFile;

/**
 * One content version of an ad: its words in both languages, its answers to the
 * category fields, its media, and the normalized text a keyword search reads.
 *
 * An edit never overwrites what visitors see: it writes a new version, and the
 * approved one keeps serving the ad until the Admin approves the new one.
 */
class WriteContent
{
    public function __construct(
        private readonly AdSlug $slugs,
        private readonly AdFieldValidator $validator,
        private readonly CategoryFieldResolver $fields,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    public function execute(Ad $ad, Category $category, array $data, array $files = []): AdContent
    {
        $version = (int) $ad->contents()->max('version') + 1;

        $content = $ad->contents()->create([
            'version' => $version,
            'status' => AdContentStatus::Pending,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'video_link' => $data['video_link'] ?? null,
            'slug' => $this->slugs->from((string) ($data['title']['ar'] ?? $data['title']['en'] ?? '')),
        ]);

        $answers = $this->validator->valuesFrom($category, $data);

        foreach ($answers as $fieldId => $value) {
            AdFieldValue::create([
                'ad_content_id' => $content->getKey(),
                'category_field_id' => $fieldId,
                'value' => $value,
            ]);
        }

        $this->storeMedia($content, $category, $files);

        // The text a keyword search reads: both languages of the title and the
        // description and every answer, normalized once here so a visitor's
        // spelling does not decide whether he finds the ad.
        $content->forceFill([
            'title_text' => ArabicText::join([$content->title['ar'] ?? '', $content->title['en'] ?? '']),
            'search_text' => ArabicText::join(array_merge([
                $content->title['ar'] ?? '',
                $content->title['en'] ?? '',
                $content->description['ar'] ?? '',
                $content->description['en'] ?? '',
            ], array_values($answers))),
        ])->save();

        return $content->refresh();
    }

    /**
     * The other side of writing content: dropping the media of a version that
     * is being replaced or removed.
     */
    public function clear(AdContent $content): void
    {
        $content->clearMediaCollection(AdContent::COLLECTION_IMAGES);
        $content->clearMediaCollection(AdContent::COLLECTION_VIDEO);
    }

    /**
     * @param  array<string, UploadedFile|array<int, UploadedFile>>  $files
     */
    private function storeMedia(AdContent $content, Category $category, array $files): void
    {
        foreach ($this->fields->forCategory($category) as $field) {
            $collection = match ($field->fieldType?->key) {
                'images' => AdContent::COLLECTION_IMAGES,
                'video' => AdContent::COLLECTION_VIDEO,
                default => null,
            };

            if ($collection === null || ! array_key_exists($field->key, $files)) {
                continue;
            }

            $uploads = is_array($files[$field->key]) ? $files[$field->key] : [$files[$field->key]];

            foreach ($uploads as $upload) {
                if ($upload instanceof UploadedFile) {
                    $content->addMedia($upload)->toMediaCollection($collection);
                }
            }
        }
    }
}

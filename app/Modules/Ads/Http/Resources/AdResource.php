<?php

namespace App\Modules\Ads\Http\Resources;

use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContent;
use App\Modules\Catalog\Support\CategoryFieldResolver;
use App\Modules\Placement\Services\RelatedAds;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * What a visitor sees of an ad: the approved version only, and whether the
 * advertiser chose to show contact details, never the numbers themselves.
 *
 * @mixin Ad
 */
class AdResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $content = $this->content();

        return [
            'id' => $this->id,
            'address' => $this->address(),
            'path' => '/ads/'.$this->address(),
            'title' => $content?->title,
            'description' => $content?->description,
            'category' => [
                'id' => $this->category?->getKey(),
                'name' => $this->category?->name,
                'slug' => $this->category?->slug,
            ],
            'location' => $this->location === null ? null : [
                'id' => $this->location->getKey(),
                'name' => $this->location->name,
                'parent_id' => $this->location->parent_id,
            ],
            'price' => $this->price === null ? null : (string) $this->price,
            'fields' => $this->answers($content),
            'media' => $this->media($content),
            'contact' => [
                'whatsapp' => (bool) $this->contact_whatsapp,
                'phone' => (bool) $this->contact_phone,
            ],
            'published_at' => $this->published_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            // The rating box: the ad's stars, and the advertiser's stars when
            // there is a public advertiser page (Epic 9 keeps the counts).
            'rating' => [
                'ad' => [
                    'average' => (float) $this->rating_avg,
                    'count' => (int) $this->reviews_count,
                ],
                'advertiser' => (float) $this->advertiser_rating_avg > 0
                    ? ['average' => (float) $this->advertiser_rating_avg]
                    : null,
            ],
            // Ads from the same category whose package allows related ads, in
            // the window the visitor landed in.
            'related' => AdCardResource::collection(app(RelatedAds::class)->for($this->resource))->resolve(),
            // What a search engine shows: a title and a description for the page.
            'meta' => $this->meta($content),
        ];
    }

    /**
     * The version a visitor reads. The owner's detail screen overrides this to
     * show the draft that is waiting for approval.
     */
    protected function content(): ?AdContent
    {
        return $this->approvedContent;
    }

    /**
     * @return array<string, mixed>
     */
    private function meta(?AdContent $content): array
    {
        $title = $content?->title ?? ['ar' => '', 'en' => ''];

        $location = $this->location?->name;

        $description = [];

        foreach (['ar', 'en'] as $locale) {
            $description[$locale] = trim(__('seo.ad_description', [
                'title' => (string) ($title[$locale] ?? $title['ar'] ?? ''),
                'location' => (string) ($location[$locale] ?? $location['ar'] ?? ''),
            ], $locale));
        }

        return ['title' => $title, 'description' => $description];
    }

    /**
     * The answers the current category still asks for. A field the Admin hid, or
     * one that belongs to a category the ad has moved away from, keeps its value
     * in the database but is not shown here.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function answers(?AdContent $content): array
    {
        if ($content === null || $this->category === null) {
            return [];
        }

        $fields = app(CategoryFieldResolver::class)->forCategory($this->category)->keyBy('id');
        $answers = [];

        $values = $content->relationLoaded('values')
            ? $content->values
            : $content->values()->with('field')->get();

        foreach ($values as $value) {
            $field = $fields->get($value->category_field_id);

            if ($field === null) {
                continue;
            }

            $answers[] = [
                'field_id' => $field->getKey(),
                'key' => $field->key,
                'label' => $field->label,
                'type' => $field->fieldType?->key,
                'value' => $value->value,
                // Choice fields store the option value; visitors read its name.
                'options' => $field->options->mapWithKeys(fn ($option) => [$option->value => $option->name])->all(),
            ];
        }

        return $answers;
    }

    /**
     * @return array<string, mixed>
     */
    protected function media(?AdContent $content): array
    {
        if ($content === null) {
            return ['images' => [], 'video' => null, 'video_link' => null];
        }

        return [
            'images' => $content->getMedia(AdContent::COLLECTION_IMAGES)
                ->map(fn ($media) => [
                    'id' => $media->getKey(),
                    'url' => $media->getUrl(),
                    'name' => $media->file_name,
                ])->values()->all(),
            'video' => $content->getFirstMediaUrl(AdContent::COLLECTION_VIDEO) ?: null,
            'video_link' => $content->video_link,
        ];
    }
}

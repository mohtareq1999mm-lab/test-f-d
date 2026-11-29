<?php

namespace App\Modules\Ads\Services;

use App\Modules\Ads\Support\MediaLimits;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryField;
use App\Modules\Catalog\Services\CategoryMediaRules;
use App\Modules\Catalog\Support\CategoryFieldResolver;
use Illuminate\Validation\Rule;

/**
 * The rules of an ad's form, built from the category it sits in: its fields,
 * their types, which of them are required, the options a choice field accepts,
 * and the media limits the ad's slot allows.
 */
class AdFieldValidator
{
    public function __construct(
        private readonly CategoryFieldResolver $resolver,
        private readonly CategoryMediaRules $media,
    ) {}

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(Category $category, MediaLimits $limits): array
    {
        $rules = [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_hidden', false)],
            'location_id' => ['nullable', 'integer', Rule::exists('locations', 'id')],
            'title' => ['required', 'array'],
            'title.ar' => ['required', 'string', 'max:120'],
            'title.en' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'array'],
            'description.ar' => ['nullable', 'string', 'max:5000'],
            'description.en' => ['nullable', 'string', 'max:5000'],
            'funding' => ['sometimes', 'string', Rule::in(['free', 'package'])],
            'contact_whatsapp' => ['sometimes', 'boolean'],
            'contact_phone' => ['sometimes', 'boolean'],
            'whatsapp_number' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/', 'required_if:contact_whatsapp,true'],
            'phone_number' => ['nullable', 'string', 'regex:/^\+?[0-9]{8,15}$/', 'required_if:contact_phone,true'],
            'video_link' => ['nullable', 'url:http,https'],
            'fields' => ['sometimes', 'array'],
        ];

        foreach ($this->resolver->forCategory($category) as $field) {
            if ($this->isMedia($field)) {
                continue;
            }

            $rules = array_merge($rules, $this->fieldRules($field));
        }

        return array_merge($rules, $this->media->forCategory($category, $limits));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function fieldRules(CategoryField $field): array
    {
        $key = 'fields.'.$field->getKey();
        $type = $field->fieldType;
        $typeKey = $type?->key ?? 'short_text';

        $rules = [
            $key => $field->is_required ? ['required'] : ['nullable'],
        ];

        if ($typeKey === 'multiple_choice') {
            $rules[$key][] = 'array';
            $rules[$key.'.*'] = ['string', Rule::in($this->optionValues($field))];

            return $rules;
        }

        $rules[$key] = array_merge($rules[$key], $this->typeRules($type?->validation_rule, $typeKey));

        if ($type?->has_options) {
            $rules[$key][] = Rule::in($this->optionValues($field));
        }

        return $rules;
    }

    /**
     * @return array<int, mixed>
     */
    private function typeRules(?string $rule, string $typeKey): array
    {
        if ($rule === null || $rule === '') {
            return $typeKey === 'images' || $typeKey === 'video' ? ['array'] : ['string'];
        }

        return explode('|', $rule);
    }

    /**
     * @return array<int, string>
     */
    private function optionValues(CategoryField $field): array
    {
        return $field->options->pluck('value')->all();
    }

    private function isMedia(CategoryField $field): bool
    {
        return in_array($field->fieldType?->key, ['images', 'video'], true);
    }

    /**
     * The answers to keep for the category's fields, keyed by field id.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, mixed>
     */
    public function valuesFrom(Category $category, array $data): array
    {
        $answers = $data['fields'] ?? [];
        $values = [];

        foreach ($this->resolver->forCategory($category) as $field) {
            if ($this->isMedia($field) || ! array_key_exists($field->getKey(), $answers)) {
                continue;
            }

            $values[$field->getKey()] = $answers[$field->getKey()];
        }

        return $values;
    }
}

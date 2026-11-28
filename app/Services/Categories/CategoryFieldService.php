<?php

namespace App\Services\Categories;

use App\Models\Category;
use App\Models\CategoryField;
use App\Models\FieldType;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\SettingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Builds the ad form of a category. A field is never deleted: removing it hides
 * it, so the answers already saved on ads keep their place, and the new required
 * fields are simply asked again at the next edit.
 */
class CategoryFieldService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SettingService $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Category $category, array $data, ?User $actor = null): CategoryField
    {
        $type = FieldType::query()->where('key', $data['field_type'])->firstOrFail();

        // The Admin is bringing back a field he removed earlier. The row and the
        // answers saved on ads are reused rather than duplicated, so nothing an
        // ad stored is orphaned by the second visit to the same key.
        $removed = $category->fields()
            ->where('key', $data['key'])
            ->where('is_hidden', true)
            ->first();

        if ($removed !== null) {
            return $this->restore($removed, $type, $data, $actor);
        }

        return DB::transaction(function () use ($category, $type, $data, $actor) {
            $field = $category->fields()->create($this->attributes($type, $data));

            $this->syncOptions($field, $data['options'] ?? []);

            $this->audit->record('category_field.created', $field, [], [
                'category_id' => $category->getKey(),
                'key' => $field->key,
                'label' => $field->label,
                'type' => $type->key,
            ], $actor);

            return $field->refresh()->load('options', 'fieldType');
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CategoryField $field, array $data, ?User $actor = null): CategoryField
    {
        $old = [
            'label' => $field->label,
            'is_required' => $field->is_required,
            'is_filterable' => $field->is_filterable,
            'is_hidden' => $field->is_hidden,
            'max_files' => $field->max_files,
            'max_size_kb' => $field->max_size_kb,
        ];

        $attributes = [];

        foreach (['field_type_id', 'label', 'placeholder', 'is_required', 'is_filterable', 'max_files', 'max_size_kb', 'allows_link'] as $key) {
            if (array_key_exists($key, $data)) {
                $attributes[$key] = $data[$key];
            }
        }

        if (array_key_exists('is_hidden', $data)) {
            $this->guardImageField($field, (bool) $data['is_hidden']);

            $attributes['is_hidden'] = (bool) $data['is_hidden'];
            $attributes['hidden_at'] = $data['is_hidden'] ? now() : null;
        }

        DB::transaction(function () use ($field, $attributes, $data, $old, $actor) {
            $field->forceFill($attributes)->save();

            if (array_key_exists('options', $data)) {
                $this->syncOptions($field, $data['options']);
            }

            $this->audit->record('category_field.updated', $field, $old, [
                'label' => $field->label,
                'is_required' => $field->is_required,
                'is_filterable' => $field->is_filterable,
                'is_hidden' => $field->is_hidden,
                'max_files' => $field->max_files,
                'max_size_kb' => $field->max_size_kb,
            ], $actor);
        });

        return $field->refresh()->load('options', 'fieldType');
    }

    /**
     * Removing a field hides it; nothing is deleted, so no ad loses an answer.
     */
    public function hide(CategoryField $field, ?User $actor = null): CategoryField
    {
        return $this->update($field, ['is_hidden' => true], $actor);
    }

    /**
     * Un-hides a field the Admin removed, with the values he typed now, and
     * keeps its primary key so every answer saved against it stays attached.
     *
     * @param  array<string, mixed>  $data
     */
    private function restore(CategoryField $field, FieldType $type, array $data, ?User $actor): CategoryField
    {
        $changes = [
            'field_type_id' => $type->getKey(),
            'label' => $data['label'],
            'placeholder' => $data['placeholder'] ?? null,
            'is_required' => (bool) ($data['is_required'] ?? false),
            'is_filterable' => (bool) ($data['is_filterable'] ?? false),
            'allows_link' => (bool) ($data['allows_link'] ?? $type->key === 'video'),
            'is_hidden' => false,
        ];

        // Options the Admin did not send are left as they were: a field that
        // comes back without them keeps the answers its ads already hold.
        if (array_key_exists('options', $data)) {
            $changes['options'] = $data['options'];
        }

        if (array_key_exists('max_files', $data)) {
            $changes['max_files'] = $data['max_files'];
        }

        if (array_key_exists('max_size_kb', $data)) {
            $changes['max_size_kb'] = $data['max_size_kb'];
        }

        return $this->update($field, $changes, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(FieldType $type, array $data): array
    {
        $attributes = [
            'field_type_id' => $type->getKey(),
            'key' => $data['key'],
            'label' => $data['label'],
            'placeholder' => $data['placeholder'] ?? null,
            'is_required' => (bool) ($data['is_required'] ?? false),
            'is_filterable' => (bool) ($data['is_filterable'] ?? false),
            'allows_link' => (bool) ($data['allows_link'] ?? $type->key === 'video'),
        ];

        if ($type->is_media) {
            $attributes['max_files'] = $data['max_files'] ?? $this->defaultMaxFiles($type->key);
            $attributes['max_size_kb'] = $data['max_size_kb'] ?? $this->defaultMaxSize($type->key);
        }

        return $attributes;
    }

    private function defaultMaxFiles(string $typeKey): int
    {
        return $typeKey === 'images'
            ? (int) $this->settings->get('content.media_max_images', 10)
            : 1;
    }

    private function defaultMaxSize(string $typeKey): int
    {
        return $typeKey === 'images'
            ? (int) $this->settings->get('content.media_max_image_kb', 5120)
            : (int) $this->settings->get('content.media_max_video_mb', 50) * 1024;
    }

    /**
     * A category keeps at least one visible image field: it is the cover on the
     * ad card (Product Owner decision).
     */
    private function guardImageField(CategoryField $field, bool $hiding): void
    {
        if (! $hiding || ! $field->fieldType()->where('key', 'images')->exists()) {
            return;
        }

        $visibleImages = CategoryField::query()
            ->where('category_id', $field->category_id)
            ->where('is_hidden', false)
            ->whereHas('fieldType', fn ($query) => $query->where('key', 'images'))
            ->count();

        if ($visibleImages <= 1) {
            throw ValidationException::withMessages([
                'is_hidden' => __('admin.category_needs_image_field'),
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $options
     */
    private function syncOptions(CategoryField $field, array $options): void
    {
        $kept = [];

        foreach (array_values($options) as $index => $option) {
            $record = $field->options()->updateOrCreate(
                ['value' => $option['value']],
                ['name' => $option['name'], 'position' => $index + 1],
            );

            $kept[] = $record->getKey();
        }

        $field->options()->whereNotIn('id', $kept)->delete();
    }
}

<?php

namespace App\Modules\Search\Services;

use App\Modules\Ads\Domain\Enums\AdContentStatus;
use App\Modules\Ads\Domain\Enums\AdFunding;
use App\Modules\Ads\Models\Ad;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\CategoryField;
use App\Modules\Catalog\Support\CategoryFieldResolver;
use App\Modules\Search\Repositories\Contracts\SearchRepository;
use App\Modules\Search\Support\ArabicText;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

/**
 * Finding ads: a keyword, the filters the category declares, and the order the
 * page needs. The search engine supplies the candidates for a keyword; the
 * filtering, the ordering and the pagination happen in one query, so the same
 * result comes back whatever engine holds the copy.
 */
class AdSearchService
{
    /** How many candidates a keyword may hand back before filtering. */
    public const CANDIDATE_LIMIT = 1000;

    public const SORTS = ['top', 'newest', 'price_asc', 'price_desc', 'featured'];

    public function __construct(
        private readonly CategoryFieldResolver $resolver,
        private readonly SearchRepository $repository,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function paginate(array $input): LengthAwarePaginator
    {
        $term = ArabicText::normalize($input['q'] ?? null);

        $query = $this->repository->visibleAds();

        if ($term !== '') {
            $ids = $this->candidates($term);

            $query->whereIn('ads.id', $ids === [] ? [0] : $ids);
        }

        $this->applyCategory($query, $input['category_id'] ?? null);
        $this->applyLocation($query, $input['location_id'] ?? null);
        $this->applyFilters($query, $input['filters'] ?? [], $input['category_id'] ?? null);

        $this->applyOrder($query, $input['sort'] ?? null, $term);

        return $query->paginate((int) ($input['per_page'] ?? 20));
    }

    /**
     * The filter panel of a category: only the fields the Admin marked as
     * filterable, with the choices they offer.
     *
     * @return array<int, array<string, mixed>>
     */
    public function filtersFor(?Category $category): array
    {
        if ($category === null) {
            return [];
        }

        return $this->resolver->forCategory($category)
            ->filter(fn (CategoryField $field) => (bool) $field->is_filterable)
            ->map(fn (CategoryField $field) => [
                'field_id' => $field->getKey(),
                'key' => $field->key,
                'label' => $field->label,
                'type' => $field->fieldType?->key,
                'options' => $field->options->map(fn ($option) => [
                    'id' => $option->getKey(),
                    'value' => $option->value,
                    'name' => $option->name,
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function candidates(string $term): array
    {
        // The approved copy is read for every candidate below, so it comes
        // with the candidates in one query instead of one query per ad. The
        // eager load goes on both callbacks: the engine reads the models
        // through one of them, and which one depends on the driver.
        $withContent = fn (Builder $query) => $query->with('approvedContent');

        return Ad::search($term, $withContent)
            ->query($withContent)
            ->take(self::CANDIDATE_LIMIT)
            ->get()
            // The engine matches a piece of a word; a visitor searching علي
            // should not be handed an ad about تعليم. Every word of the query
            // has to start a word of the ad, and the last one may be a prefix
            // he is still typing.
            ->filter(fn (Ad $ad) => $this->matchesTerm((string) ($ad->approvedContent?->search_text ?? ''), $term))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function matchesTerm(string $text, string $term): bool
    {
        $haystack = ' '.$text.' ';
        $words = array_values(array_filter(explode(' ', $term), fn (string $word) => $word !== ''));
        $last = count($words) - 1;

        foreach ($words as $index => $word) {
            $quoted = preg_quote($word, '/');

            $found = $index === $last
                ? preg_match('/(?:^| )'.$quoted.'/u', $haystack) === 1
                : str_contains($haystack, ' '.$word.' ');

            if (! $found) {
                return false;
            }
        }

        return $words !== [];
    }

    private function applyCategory(Builder $query, mixed $categoryId): void
    {
        if ($categoryId === null) {
            return;
        }

        $category = $this->repository->findCategory($categoryId);

        $query->whereIn('ads.category_id', array_merge([$category->getKey()], $category->descendantIds()));
    }

    private function applyLocation(Builder $query, mixed $locationId): void
    {
        if ($locationId === null) {
            return;
        }

        $location = $this->repository->findLocation($locationId);

        $query->whereIn('ads.location_id', array_merge([$location->getKey()], $location->descendantIds()));
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters, mixed $categoryId): void
    {
        if ($filters === []) {
            return;
        }

        if ($categoryId === null) {
            throw ValidationException::withMessages(['filters' => __('search.filters_need_category')]);
        }

        $fields = $this->resolver->forCategory($this->repository->findCategory($categoryId))
            ->filter(fn (CategoryField $field) => (bool) $field->is_filterable)
            ->keyBy('id');

        foreach ($filters as $fieldId => $value) {
            $field = $fields->get((int) $fieldId);

            if ($field === null) {
                throw ValidationException::withMessages(['filters' => __('search.unknown_filter')]);
            }

            $this->applyField($query, $field, $value);
        }
    }

    private function applyField(Builder $query, CategoryField $field, mixed $value): void
    {
        $type = $field->fieldType?->key;

        $query->whereHas('approvedContent.values', function (Builder $values) use ($field, $type, $value): void {
            $values->where('category_field_id', $field->getKey());

            match ($type) {
                'number' => $this->applyRange($values, $value),
                'yes_no' => $values->whereRaw("json_extract(value, '$') = ?", [$this->truthy($value) ? 1 : 0]),
                'multiple_choice' => $this->applyChoices($values, $value),
                default => $values->whereRaw("json_extract(value, '$') = ?", [(string) $this->single($value)]),
            };
        });
    }

    /**
     * A number field filters by range: min, max, or both.
     */
    private function applyRange(Builder $values, mixed $value): void
    {
        $range = is_array($value) ? $value : ['min' => $value];

        if (isset($range['min'])) {
            $values->whereRaw("CAST(json_extract(value, '$') AS DECIMAL(12,2)) >= ?", [(float) $range['min']]);
        }

        if (isset($range['max'])) {
            $values->whereRaw("CAST(json_extract(value, '$') AS DECIMAL(12,2)) <= ?", [(float) $range['max']]);
        }
    }

    /**
     * A choice field matches any of the chosen options; the value is stored as
     * JSON, so the option is matched with its quotes around it.
     */
    private function applyChoices(Builder $values, mixed $value): void
    {
        $choices = is_array($value) ? $value : [$value];

        $values->where(function (Builder $inner) use ($choices): void {
            foreach ($choices as $choice) {
                $inner->orWhereRaw('value LIKE ?', ['%"'.str_replace('"', '', (string) $choice).'"%']);
            }
        });
    }

    private function applyOrder(Builder $query, ?string $sort, string $term): void
    {
        if ($sort !== null) {
            $this->applySort($query, $sort);

            return;
        }

        // A keyword search is ordered by how well the ad matches, never by who
        // paid: a paid ad is not a better answer to a word.
        if ($term !== '') {
            $this->applyRelevance($query, $term);

            return;
        }

        $this->applyCategoryOrder($query);
    }

    /**
     * How well an ad answers the word: the whole title, then a title that
     * starts with it, then a title that contains it, then anything else that
     * matched (the description or an answer). Newest breaks a tie.
     */
    private function applyRelevance(Builder $query, string $term): void
    {
        $approved = AdContentStatus::Approved->value;
        $inTitle = 'select 1 from ad_contents c where c.ad_id = ads.id and c.status = ? and c.title_text like ?';

        $query->orderByRaw(
            "case
                when exists (select 1 from ad_contents c where c.ad_id = ads.id and c.status = ? and c.title_text = ?) then 0
                when exists ({$inTitle}) then 1
                when exists ({$inTitle}) then 2
                else 3
            end",
            [$approved, $term, $approved, $term.'%', $approved, '%'.$term.'%'],
        )->orderByDesc('ads.published_at')->orderByDesc('ads.id');
    }

    /**
     * The category page: pinned ads, then the paid queue, then free ads, newest
     * first in each group.
     */
    private function applyCategoryOrder(Builder $query): void
    {
        $query->orderByDesc('ads.is_pinned')
            ->orderByRaw('case when ads.funding_source = ? then 0 else 1 end', [AdFunding::Package->value])
            ->orderByRaw('case when ads.queue_rank is null then 1 else 0 end')
            ->orderBy('ads.queue_rank')
            ->orderByDesc('ads.published_at')
            ->orderByDesc('ads.id');
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            // Most good reviews first: the count of four and five star reviews,
            // and a higher average wins a tie.
            'top' => $query->orderByDesc('ads.good_reviews_count')
                ->orderByDesc('ads.rating_avg')
                ->orderByDesc('ads.published_at')
                ->orderByDesc('ads.id'),
            'newest' => $query->orderByDesc('ads.published_at')->orderByDesc('ads.id'),
            'price_asc' => $query->orderByRaw('case when ads.price is null then 1 else 0 end')
                ->orderBy('ads.price')
                ->orderByDesc('ads.id'),
            'price_desc' => $query->orderByRaw('case when ads.price is null then 1 else 0 end')
                ->orderByDesc('ads.price')
                ->orderByDesc('ads.id'),
            // Featured first: the ads someone paid for, then the rest.
            'featured' => $query->orderByRaw('case when ads.funding_source = ? then 0 else 1 end', [AdFunding::Package->value])
                ->orderByDesc('ads.published_at')
                ->orderByDesc('ads.id'),
            default => $this->applyCategoryOrder($query),
        };
    }

    private function single(mixed $value): mixed
    {
        if (is_array($value)) {
            return reset($value);
        }

        return $value;
    }

    private function truthy(mixed $value): bool
    {
        $value = $this->single($value);

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}

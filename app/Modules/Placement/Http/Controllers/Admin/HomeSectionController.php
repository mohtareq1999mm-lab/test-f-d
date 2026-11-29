<?php

namespace App\Modules\Placement\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Http\Resources\HomeSectionResource;
use App\Modules\Placement\Models\HomeSection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The home page the Admin builds: a section is a type, text in both languages,
 * a visible period and a place in the order.
 */
class HomeSectionController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function index(): JsonResponse
    {
        $sections = HomeSection::query()->orderBy('position')->orderBy('id')->get();

        return response()->json(['data' => HomeSectionResource::collection($sections)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $section = HomeSection::query()->create([
            'type' => $data['type'],
            'position' => (int) HomeSection::query()->max('position') + 1,
            'is_visible' => (bool) ($data['is_visible'] ?? true),
            'visible_from' => $data['visible_from'] ?? null,
            'visible_until' => $data['visible_until'] ?? null,
            'title' => $data['title'],
            'body' => $data['body'] ?? null,
            'settings' => $data['settings'] ?? null,
        ]);

        $this->storeImage($request, $section);

        $this->audit->record('home.section_created', $section, [], [
            'type' => $section->type,
            'position' => $section->position,
        ], $request->user());

        return response()->json(['data' => new HomeSectionResource($section->refresh())], 201);
    }

    public function update(Request $request, HomeSection $section): JsonResponse
    {
        $data = $this->validated($request, $section);

        $old = ['type' => $section->type, 'title' => $section->title, 'is_visible' => $section->is_visible];

        $section->fill(array_intersect_key($data, array_flip([
            'type', 'is_visible', 'visible_from', 'visible_until', 'title', 'body', 'settings',
        ])))->save();

        $this->storeImage($request, $section);

        $this->audit->record('home.section_updated', $section, $old, [
            'type' => $section->type,
            'is_visible' => $section->is_visible,
        ], $request->user());

        return response()->json(['data' => new HomeSectionResource($section->refresh())]);
    }

    public function destroy(Request $request, HomeSection $section): JsonResponse
    {
        $old = ['type' => $section->type, 'title' => $section->title];

        $section->delete();

        $this->audit->record('home.section_deleted', $section, $old, [], $request->user());

        return response()->json(['message' => __('admin.home_section_deleted')]);
    }

    public function reorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', Rule::exists('home_sections', 'id')],
        ]);

        $old = HomeSection::query()->orderBy('position')->pluck('position', 'id')->all();

        foreach ($data['ids'] as $index => $id) {
            HomeSection::query()->whereKey($id)->update(['position' => $index + 1]);
        }

        $this->audit->record('home.sections_reordered', 'home_sections', $old, ['ids' => $data['ids']], $request->user());

        return response()->json([
            'data' => HomeSectionResource::collection(HomeSection::query()->orderBy('position')->get()),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?HomeSection $section = null): array
    {
        return $request->validate([
            'type' => [$section === null ? 'required' : 'sometimes', Rule::in(HomeSection::TYPES)],
            'title' => [$section === null ? 'required' : 'sometimes', 'array'],
            'title.ar' => ['required_with:title', 'string', 'max:160'],
            'title.en' => ['nullable', 'string', 'max:160'],
            'body' => ['sometimes', 'nullable', 'array'],
            'body.ar' => ['nullable', 'string'],
            'body.en' => ['nullable', 'string'],
            'settings' => ['sometimes', 'nullable', 'array'],
            'is_visible' => ['sometimes', 'boolean'],
            'visible_from' => ['sometimes', 'nullable', 'date'],
            'visible_until' => ['sometimes', 'nullable', 'date', 'after_or_equal:visible_from'],
            'image' => ['sometimes', 'image', 'max:5120'],
        ]);
    }

    private function storeImage(Request $request, HomeSection $section): void
    {
        if ($request->hasFile('image')) {
            $section->addMediaFromRequest('image')->toMediaCollection(HomeSection::COLLECTION_IMAGE);
        }
    }
}

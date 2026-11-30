<?php

namespace App\Modules\Placement\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Placement\Http\Resources\HomeSectionResource;
use App\Modules\Placement\Models\HomeSection;
use App\Modules\Placement\Repositories\Contracts\HomeSectionRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The home page the Admin builds: a section is a type, text in both languages,
 * a visible period and a place in the order.
 */
class HomeSectionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly HomeSectionRepository $sections,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => HomeSectionResource::collection($this->sections->ordered())]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $section = $this->sections->create([
            'type' => $data['type'],
            'position' => $this->sections->nextPosition(),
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

        $old = $this->sections->positions();

        $this->sections->moveTo($data['ids']);

        $this->audit->record('home.sections_reordered', 'home_sections', $old, ['ids' => $data['ids']], $request->user());

        return response()->json([
            'data' => HomeSectionResource::collection($this->sections->ordered()),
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

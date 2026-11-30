<?php

namespace App\Modules\Reviews\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Reviews\Http\Resources\ReportReasonResource;
use App\Modules\Reviews\Models\ReportReason;
use App\Modules\Reviews\Repositories\Contracts\ReportReasonRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The reasons visitors may pick from. Admins own the list, so a new kind of
 * abuse does not need a deployment.
 */
class AdminReportReasonController extends Controller
{
    public function __construct(private readonly ReportReasonRepository $reasons) {}

    public function index(): AnonymousResourceCollection
    {
        return ReportReasonResource::collection(
            $this->reasons->ordered()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);

        $reason = $this->reasons->create($data);

        return (new ReportReasonResource($reason))->response()->setStatusCode(201);
    }

    public function update(ReportReason $reportReason, Request $request): ReportReasonResource
    {
        $reportReason->fill($this->validated($request, true))->save();

        return new ReportReasonResource($reportReason);
    }

    public function destroy(ReportReason $reportReason): JsonResponse
    {
        $reportReason->delete();

        return response()->json(['data' => ['deleted' => true]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $partial = false): array
    {
        $required = $partial ? 'sometimes' : 'required';

        return $request->validate([
            'name' => [$required, 'array'],
            'name.ar' => [$required, 'string', 'max:255'],
            'name.en' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);
    }
}

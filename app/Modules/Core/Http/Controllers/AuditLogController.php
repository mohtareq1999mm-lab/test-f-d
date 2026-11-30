<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\AuditLogIndexRequest;
use App\Modules\Core\Http\Resources\AuditLogResource;
use App\Modules\Core\Repositories\Contracts\AuditLogRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

class AuditLogController extends Controller
{
    public function __construct(private readonly AuditLogRepository $logs) {}

    public function index(AuditLogIndexRequest $request): JsonResponse
    {
        $request->validated();

        $logs = $this->logs->paginateFiltered(
            Arr::only($request->query(), ['action', 'actor_id', 'target_type', 'from', 'to']),
            (int) $request->query('per_page', 50),
        );

        return AuditLogResource::collection($logs)->response();
    }
}

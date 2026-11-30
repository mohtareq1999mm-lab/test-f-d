<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\AuditLogIndexRequest;
use App\Modules\Core\Http\Resources\AuditLogResource;
use App\Modules\Core\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class AuditLogController extends Controller
{
    public function index(AuditLogIndexRequest $request): JsonResponse
    {
        $request->validated();

        $logs = AuditLog::query()
            ->when($request->query('action'), fn ($query, $action) => $query->where('action', $action))
            ->when($request->query('actor_id'), fn ($query, $actor) => $query->where('actor_id', $actor))
            ->when($request->query('target_type'), fn ($query, $type) => $query->where('target_type', $type))
            ->when($request->query('from'), fn ($query, $from) => $query->where('created_at', '>=', Carbon::parse($from)))
            ->when($request->query('to'), fn ($query, $to) => $query->where('created_at', '<=', Carbon::parse($to)))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) $request->query('per_page', 50));

        return AuditLogResource::collection($logs)->response();
    }
}

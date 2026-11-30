<?php

namespace App\Modules\Catalog\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\FieldType;
use App\Modules\Catalog\Repositories\Contracts\FieldTypeRepository;
use Illuminate\Http\JsonResponse;

class FieldTypeController extends Controller
{
    public function __construct(private readonly FieldTypeRepository $repository) {}

    public function index(): JsonResponse
    {
        $types = $this->repository->allOrdered()->map(fn (FieldType $type) => [
            'key' => $type->key,
            'name' => $type->name,
            'is_media' => $type->is_media,
            'has_options' => $type->has_options,
        ]);

        return response()->json(['data' => $types]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\FieldType;
use Illuminate\Http\JsonResponse;

class FieldTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $types = FieldType::query()->orderBy('id')->get()->map(fn (FieldType $type) => [
            'key' => $type->key,
            'name' => $type->name,
            'is_media' => $type->is_media,
            'has_options' => $type->has_options,
        ]);

        return response()->json(['data' => $types]);
    }
}

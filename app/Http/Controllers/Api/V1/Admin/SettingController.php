<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Http\Resources\SettingResource;
use App\Models\Setting;
use App\Services\Settings\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(private readonly SettingService $settings) {}

    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SettingResource::collection($this->settings->all()->values()),
        ]);
    }

    public function update(UpdateSettingRequest $request, Setting $setting): JsonResponse
    {
        $updated = $this->settings->set($setting->key, $request->input('value'), $request->user());

        return response()->json(['data' => new SettingResource($updated)]);
    }
}

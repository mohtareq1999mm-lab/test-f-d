<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Http\Requests\Admin\UpdateSettingRequest;
use App\Modules\Core\Http\Resources\SettingResource;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\SettingService;
use Illuminate\Http\JsonResponse;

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

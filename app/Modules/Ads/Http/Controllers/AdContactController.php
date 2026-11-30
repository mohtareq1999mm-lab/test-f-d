<?php

namespace App\Modules\Ads\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Http\Requests\AdContactStoreRequest;
use App\Modules\Ads\Models\Ad;
use App\Modules\Ads\Models\AdContactEvent;
use Illuminate\Http\JsonResponse;

/**
 * Contact details are for logged-in users only, and only when the advertiser
 * chose to show them on this ad. The numbers are never part of the ad's public
 * body.
 */
class AdContactController extends Controller
{
    public function show(Ad $ad): JsonResponse
    {
        abort_unless($ad->isVisible(), 404);

        return response()->json([
            'data' => [
                'whatsapp' => $ad->contact_whatsapp ? $ad->whatsapp_number : null,
                'phone' => $ad->contact_phone ? $ad->phone_number : null,
            ],
        ]);
    }

    public function store(AdContactStoreRequest $request, Ad $ad): JsonResponse
    {
        abort_unless($ad->isVisible(), 404);

        $data = $request->validated();

        AdContactEvent::create([
            'ad_id' => $ad->getKey(),
            'user_id' => $request->user()?->getKey(),
            'type' => $data['type'],
        ]);

        return response()->json(['message' => __('ads.event_recorded')], 201);
    }
}

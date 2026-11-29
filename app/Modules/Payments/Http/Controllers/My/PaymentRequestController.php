<?php

namespace App\Modules\Payments\Http\Controllers\My;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\MediaResponse;
use App\Modules\Payments\Http\Resources\PaymentRequestResource;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Repositories\Contracts\PaymentRequestRepository;
use App\Modules\Payments\Services\PaymentRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The advertiser's side of a purchase: ask for a package, send the proof, and
 * follow the request until the Admin acts.
 */
class PaymentRequestController extends Controller
{
    public function __construct(
        private readonly PaymentRequestService $requests,
        private readonly PaymentRequestRepository $repository,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $requests = $this->repository->forUser((int) $request->user()->getKey());

        return response()->json(['data' => PaymentRequestResource::collection($requests)]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
            'note' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $created = $this->requests->submit(
            $request->user(),
            $data,
            $request->file('proof'),
        );

        return response()->json([
            'data' => new PaymentRequestResource($created->load('paymentMethod')),
            'message' => __('payments.request_submitted'),
        ], 201);
    }

    public function show(Request $request, PaymentRequest $paymentRequest): JsonResponse
    {
        $this->authorizeOwner($request, $paymentRequest);

        return response()->json([
            'data' => new PaymentRequestResource($paymentRequest->load(['paymentMethod', 'invoice'])),
        ]);
    }

    public function proof(Request $request, PaymentRequest $paymentRequest): StreamedResponse
    {
        $this->authorizeOwner($request, $paymentRequest);

        $media = $paymentRequest->proof();

        abort_if($media === null, 404, __('payments.proof_not_found'));

        return MediaResponse::file($media);
    }

    private function authorizeOwner(Request $request, PaymentRequest $paymentRequest): void
    {
        abort_unless($paymentRequest->user_id === $request->user()->getKey(), 404, __('payments.request_not_found'));
    }
}

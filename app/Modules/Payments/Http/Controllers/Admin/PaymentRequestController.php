<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\MediaResponse;
use App\Modules\Payments\Http\Requests\Admin\PaymentRequestIndexRequest;
use App\Modules\Payments\Http\Requests\Admin\PaymentRequestRejectRequest;
use App\Modules\Payments\Http\Resources\PaymentRequestResource;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Repositories\Contracts\PaymentRequestRepository;
use App\Modules\Payments\Services\PaymentRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The review screen: what is waiting, what it is worth, the proof behind it,
 * and the two decisions the Admin can take.
 */
class PaymentRequestController extends Controller
{
    public function __construct(
        private readonly PaymentRequestService $requests,
        private readonly PaymentRequestRepository $repository,
    ) {}

    public function index(PaymentRequestIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $requests = $this->repository->paginateForAdmin($data);

        return response()->json([
            'data' => PaymentRequestResource::collection($requests->items()),
            'meta' => [
                'current_page' => $requests->currentPage(),
                'last_page' => $requests->lastPage(),
                'per_page' => $requests->perPage(),
                'total' => $requests->total(),
            ],
        ]);
    }

    public function approve(Request $request, PaymentRequest $paymentRequest): JsonResponse
    {
        $approved = $this->requests->approve($paymentRequest, $request->user());

        return response()->json([
            'data' => new PaymentRequestResource($approved->load(['user', 'paymentMethod', 'invoice'])),
            'message' => __('payments.approved'),
        ]);
    }

    public function reject(PaymentRequestRejectRequest $request, PaymentRequest $paymentRequest): JsonResponse
    {
        $data = $request->validated();

        $rejected = $this->requests->reject($paymentRequest, $request->user(), $data['reason']);

        return response()->json([
            'data' => new PaymentRequestResource($rejected->load(['user', 'paymentMethod', 'invoice'])),
            'message' => __('payments.rejected'),
        ]);
    }

    /**
     * The proof itself. It is behind the payments permission, so a user who
     * guesses an id still cannot read someone else's receipt.
     */
    public function proof(PaymentRequest $paymentRequest): StreamedResponse
    {
        $media = $paymentRequest->proof();

        abort_if($media === null, 404, __('payments.proof_not_found'));

        return MediaResponse::file($media);
    }
}

<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\MediaResponse;
use App\Modules\Payments\Enums\PaymentRequestStatus;
use App\Modules\Payments\Http\Resources\PaymentRequestResource;
use App\Modules\Payments\Models\PaymentRequest;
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
    public function __construct(private readonly PaymentRequestService $requests) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'string', 'in:pending,approved,rejected,all'],
            'package_id' => ['nullable', 'integer', 'exists:packages,id'],
            'payment_method_id' => ['nullable', 'integer', 'exists:payment_methods,id'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $status = $data['status'] ?? PaymentRequestStatus::Pending->value;

        $requests = PaymentRequest::query()
            ->with(['user', 'paymentMethod', 'invoice'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($data['package_id'] ?? null, fn ($query, $id) => $query->where('package_id', $id))
            ->when($data['payment_method_id'] ?? null, fn ($query, $id) => $query->where('payment_method_id', $id))
            ->when($data['user_id'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
            ->when($data['from'] ?? null, fn ($query, $from) => $query->where('created_at', '>=', $from))
            ->when($data['to'] ?? null, fn ($query, $to) => $query->where('created_at', '<=', $to))
            ->orderBy('id')
            ->paginate(20);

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

    public function reject(Request $request, PaymentRequest $paymentRequest): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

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

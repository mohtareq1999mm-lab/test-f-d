<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Http\Resources\PaymentMethodResource;
use App\Modules\Payments\Models\PaymentMethod;
use App\Modules\Payments\Repositories\Contracts\PaymentMethodRepository;
use App\Modules\Payments\Services\PaymentMethodService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The Admin's payment methods: add one, change its number, disable it.
 */
class PaymentMethodController extends Controller
{
    public function __construct(
        private readonly PaymentMethodService $methods,
        private readonly PaymentMethodRepository $repository,
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['data' => PaymentMethodResource::collection($this->repository->ordered())]);
    }

    public function store(Request $request): JsonResponse
    {
        $method = $this->methods->create($this->validated($request, true), $request->user());

        return response()->json([
            'data' => new PaymentMethodResource($method),
            'message' => __('payments.method_created'),
        ], 201);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): JsonResponse
    {
        $updated = $this->methods->update($paymentMethod, $this->validated($request, false), $request->user());

        return response()->json([
            'data' => new PaymentMethodResource($updated),
            'message' => __('payments.method_updated'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        return $request->validate([
            'name' => [$required, 'array'],
            'name.ar' => [$required, 'string', 'max:120'],
            'name.en' => ['nullable', 'string', 'max:120'],
            'instructions' => ['nullable', 'array'],
            'instructions.ar' => ['nullable', 'string', 'max:2000'],
            'instructions.en' => ['nullable', 'string', 'max:2000'],
            'account_number' => [$required, 'string', 'max:120'],
            'type' => ['sometimes', 'string', 'in:manual'],
            'is_enabled' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);
    }
}

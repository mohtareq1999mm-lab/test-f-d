<?php

namespace App\Modules\Payments\Actions;

use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Repositories\Contracts\PaymentRequestRepository;
use Illuminate\Validation\ValidationException;

/**
 * A request is decided once. The row is locked for the decision, so two admins
 * pressing approve at the same moment cannot both get through.
 */
class LockPendingRequest
{
    public function __construct(private readonly PaymentRequestRepository $repository) {}

    public function execute(PaymentRequest $request): PaymentRequest
    {
        $locked = $this->repository->lock($request);

        if (! $locked->isPending()) {
            throw ValidationException::withMessages(['status' => __('payments.already_reviewed')]);
        }

        return $locked;
    }
}

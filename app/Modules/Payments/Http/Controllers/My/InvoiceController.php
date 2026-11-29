<?php

namespace App\Modules\Payments\Http\Controllers\My;

use App\Http\Controllers\Controller;
use App\Modules\Ads\Support\MediaResponse;
use App\Modules\Payments\Http\Resources\InvoiceResource;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Repositories\Contracts\InvoiceRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The invoices of one account: the frozen numbers and the PDF that was written
 * when the payment was approved.
 */
class InvoiceController extends Controller
{
    public function __construct(private readonly InvoiceRepository $repository) {}

    public function index(Request $request): JsonResponse
    {
        $invoices = $this->repository->forUser((int) $request->user()->getKey());

        return response()->json(['data' => InvoiceResource::collection($invoices)]);
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorizeOwner($request, $invoice);

        return response()->json(['data' => new InvoiceResource($invoice)]);
    }

    public function download(Request $request, Invoice $invoice): StreamedResponse
    {
        $this->authorizeOwner($request, $invoice);

        $media = $invoice->getMedia(Invoice::COLLECTION_PDF)->first();

        abort_if($media === null, 404, __('payments.invoice_not_found'));

        return MediaResponse::file($media);
    }

    private function authorizeOwner(Request $request, Invoice $invoice): void
    {
        abort_unless($invoice->user_id === $request->user()->getKey(), 404, __('payments.invoice_not_found'));
    }
}

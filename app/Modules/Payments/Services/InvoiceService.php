<?php

namespace App\Modules\Payments\Services;

use App\Modules\Core\Models\User;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\SettingService;
use App\Modules\Core\Support\BusinessClock;
use App\Modules\Payments\Models\Invoice;
use App\Modules\Payments\Models\PaymentRequest;
use App\Modules\Payments\Repositories\Contracts\InvoiceRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * An invoice is written once, at approval, and never recalculated: the package
 * name, the price, the discount and the total are copied into the row and the
 * PDF is generated from that copy.
 *
 * The number is sequential per business year: INV-2026-000123.
 */
class InvoiceService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly SettingService $settings,
        private readonly BusinessClock $clock,
        private readonly InvoiceRepository $repository,
    ) {}

    public function issue(PaymentRequest $request, ?User $actor = null): Invoice
    {
        return DB::transaction(function () use ($request, $actor) {
            $invoice = $this->repository->create([
                'number' => $this->nextNumber(),
                'user_id' => $request->user_id,
                'payment_request_id' => $request->getKey(),
                'subscription_id' => $request->subscription_id,
                'package_name' => $request->package_name,
                'user_name' => (string) $request->user->name,
                'user_email' => (string) $request->user->email,
                'price' => $request->price,
                'discount_amount' => $request->discount_amount,
                'total_amount' => $request->total_amount,
                'currency' => (string) $this->settings->get('general.currency', 'EGP'),
                'coupon_code' => $request->coupon_code,
                'issued_at' => now(),
            ]);

            $invoice->addMediaFromString($this->render($invoice))
                ->usingFileName($invoice->number.'.pdf')
                ->toMediaCollection(Invoice::COLLECTION_PDF);

            $this->audit->record('invoice.issued', $invoice, [], [
                'number' => $invoice->number,
                'total_amount' => (string) $invoice->total_amount,
            ], $actor);

            return $invoice->refresh();
        });
    }

    /**
     * The next number of the business year. The counter row is locked, so two
     * approvals in the same second cannot take the same number.
     */
    public function nextNumber(): string
    {
        $year = (int) substr($this->clock->businessDate($this->clock->now()), 0, 4);

        $counter = DB::table('invoice_counters')->where('year', $year)->lockForUpdate()->first();

        if ($counter === null) {
            DB::table('invoice_counters')->insert(['year' => $year, 'last_number' => 0]);
            $counter = DB::table('invoice_counters')->where('year', $year)->lockForUpdate()->first();
        }

        $next = (int) $counter->last_number + 1;

        DB::table('invoice_counters')->where('year', $year)->update(['last_number' => $next]);

        return sprintf('INV-%d-%06d', $year, $next);
    }

    /**
     * The PDF, as bytes. Arabic is shaped and right-aligned by mPDF with its
     * bundled XB Riyaz font, and the signature image from settings is placed
     * under the totals when one is configured.
     */
    public function render(Invoice $invoice): string
    {
        $tempDir = storage_path('app/mpdf');

        if (! is_dir($tempDir)) {
            mkdir($tempDir, 0775, true);
        }

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'tempDir' => $tempDir,
            'default_font' => 'xbriyaz',
        ]);

        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;

        $mpdf->WriteHTML(view('invoices.pdf', [
            'invoice' => $invoice,
            'issuedOn' => $this->clock->businessDate($invoice->issued_at),
            'signature' => $this->signaturePath(),
        ])->render());

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * The signature or stamp the Admin uploaded in settings, as a path mPDF can
     * read, or null when none is configured.
     */
    public function signaturePath(): ?string
    {
        $path = $this->settings->get('payments.invoice_signature_path');

        if (! is_string($path) || $path === '') {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($path) ? $disk->path($path) : null;
    }
}

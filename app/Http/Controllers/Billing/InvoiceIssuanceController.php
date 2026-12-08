<?php

namespace App\Http\Controllers\Billing;

use App\Http\Requests\Billing\IssueInvoiceRequest;
use App\Services\InvoiceIssuanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Controller penerbitan (issuance) draft invoice menjadi issued secara atomik.
 *
 * Seluruh validasi Whole-Bon, klaim active_sale_item_id (Alt 3B Lock-on-Issue),
 * dan registrasi nomor dokumen manual tahunan (TBD-07 DECIDED) didelegasikan ke InvoiceIssuanceService.
 */
class InvoiceIssuanceController extends BaseBillingController
{
    public function __construct(
        protected InvoiceIssuanceService $issuanceService
    ) {}

    /**
     * Menerbitkan draft invoice menjadi issued.
     */
    public function store(IssueInvoiceRequest $request, int $invoice): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $invoice) {
            $issued = $this->issuanceService->issueInvoice(
                $invoice,
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = "Invoice {$issued->invoice_number} berhasil diterbitkan.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $issued,
                ], 200);
            }

            return $this->redirectToInvoice($issued->id, $message);
        });
    }
}


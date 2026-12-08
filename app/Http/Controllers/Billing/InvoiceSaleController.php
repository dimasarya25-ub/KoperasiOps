<?php

namespace App\Http\Controllers\Billing;

use App\Http\Requests\Billing\AttachInvoiceSalesRequest;
use App\Http\Requests\Billing\DetachInvoiceSaleRequest;
use App\Services\InvoiceDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Controller penambahan dan pengeluaran Bon secara utuh pada draft invoice (Whole-Bon Billing).
 */
class InvoiceSaleController extends BaseBillingController
{
    public function __construct(
        protected InvoiceDraftService $draftService
    ) {}

    /**
     * Menambahkan satu atau beberapa Bon utuh dari cabang yang sama ke draft invoice.
     */
    public function store(AttachInvoiceSalesRequest $request, int $invoice): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $invoice) {
            $updated = $this->draftService->addSales(
                $invoice,
                $request->saleIds(),
                $this->authenticatedUser()
            );

            $message = 'Bon utuh berhasil ditambahkan ke draft invoice.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $updated,
                ], 200);
            }

            return $this->redirectToInvoice($updated->id, $message);
        });
    }

    /**
     * Mengeluarkan satu Bon secara utuh (beserta seluruh baris itemnya) dari draft invoice.
     */
    public function destroy(DetachInvoiceSaleRequest $request, int $invoice, int $sale): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $invoice, $sale) {
            $updated = $this->draftService->removeSale(
                $invoice,
                $sale,
                $this->authenticatedUser()
            );

            $message = 'Bon berhasil dikeluarkan secara utuh dari draft invoice.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $updated,
                ], 200);
            }

            return $this->redirectToInvoice($updated->id, $message);
        });
    }
}


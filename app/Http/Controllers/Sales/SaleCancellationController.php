<?php

namespace App\Http\Controllers\Sales;

use App\Http\Requests\Sales\CancelSaleRequest;
use App\Services\SaleCancellationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Controller pembatalan transaksi Bon berstatus posted beserta pembalikan mutasi stok atomik.
 *
 * Mendelegasikan seluruh validasi billing guard dan contra-entry reversal ke SaleCancellationService.
 */
class SaleCancellationController extends BaseSalesController
{
    public function __construct(
        protected SaleCancellationService $cancellationService
    ) {}

    /**
     * Membatalkan Bon berstatus posted via SaleCancellationService.
     */
    public function store(CancelSaleRequest $request, int $sale): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $sale) {
            $cancelled = $this->cancellationService->cancelSale(
                $sale,
                $request->cancellationReason(),
                $this->authenticatedUser()
            );

            $message = "Bon {$cancelled->sale_number} berhasil dibatalkan dan saldo stok telah dipulihkan.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $cancelled,
                ], 200);
            }

            return $this->redirectToSale($cancelled->id, $message);
        });
    }
}

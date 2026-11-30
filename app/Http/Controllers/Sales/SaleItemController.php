<?php

namespace App\Http\Controllers\Sales;

use App\Http\Requests\Sales\StoreSaleItemRequest;
use App\Http\Requests\Sales\UpdateSaleItemRequest;
use App\Services\SaleDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controller pengelolaan item baris pada transaksi Bon berstatus draft.
 *
 * Seluruh penambahan, pembaruan, dan penghapusan item didelegasikan ke SaleDraftService.
 */
class SaleItemController extends BaseSalesController
{
    public function __construct(
        protected SaleDraftService $draftService
    ) {}

    /**
     * Menambahkan satu item baru ke draft Bon via SaleDraftService.
     */
    public function store(StoreSaleItemRequest $request, int $sale): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $sale) {
            $item = $this->draftService->addItem(
                $sale,
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = 'Item rincian Bon berhasil ditambahkan.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $item,
                ], 201);
            }

            return $this->redirectToSale($sale, $message);
        });
    }

    /**
     * Memperbarui item milik draft Bon via SaleDraftService.
     */
    public function update(UpdateSaleItemRequest $request, int $sale, int $item): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $sale, $item) {
            $updatedItem = $this->draftService->updateItem(
                $sale,
                $item,
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = 'Item rincian Bon berhasil diperbarui.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $updatedItem,
                ], 200);
            }

            return $this->redirectToSale($sale, $message);
        });
    }

    /**
     * Menghapus item milik draft Bon via SaleDraftService.
     */
    public function destroy(Request $request, int $sale, int $item): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $sale, $item) {
            $updatedSale = $this->draftService->removeItem(
                $sale,
                $item,
                $this->authenticatedUser()
            );

            $message = 'Item rincian Bon berhasil dihapus.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $updatedSale,
                ], 200);
            }

            return $this->redirectToSale($sale, $message);
        });
    }
}

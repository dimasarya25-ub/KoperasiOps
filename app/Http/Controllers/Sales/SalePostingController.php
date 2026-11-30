<?php

namespace App\Http\Controllers\Sales;

use App\Http\Requests\Sales\PostSaleRequest;
use App\Services\SalePostingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Controller pembukuan (posting) transaksi Bon dari status draft menjadi posted.
 *
 * Mendelegasikan eksekusi atomik, alokasi nomor Bon, dan pemotongan stok ke SalePostingService.
 */
class SalePostingController extends BaseSalesController
{
    public function __construct(
        protected SalePostingService $postingService
    ) {}

    /**
     * Memposting Bon draft menjadi posted via SalePostingService.
     */
    public function store(PostSaleRequest $request, int $sale): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $sale) {
            $posted = $this->postingService->postSale(
                $sale,
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = "Bon {$posted->sale_number} berhasil diposting dan stok fisik telah diperbarui.";

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $posted,
                ], 200);
            }

            return $this->redirectToSale($posted->id, $message);
        });
    }
}

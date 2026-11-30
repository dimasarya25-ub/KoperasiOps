<?php

namespace App\Services;

use App\Exceptions\AlreadyReversedException;
use App\Exceptions\CannotCancelBilledSaleException;
use App\Exceptions\CannotReverseReversalException;
use App\Exceptions\EmptySaleException;
use App\Exceptions\InvalidMutationStateException;
use App\Exceptions\InvalidSaleStateException;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Service pembatalan transaksi Bon yang telah diposting secara atomik.
 *
 * Bertindak sebagai pemilik batas transaksi database terluar (DB::transaction(..., 3)),
 * menegakkan Billing Guard (seluruh item wajib unbilled), menerapkan lock hierarchy
 * Sale -> SaleItem -> Product (ASC) -> StockMutation (ASC), serta mengeksekusi
 * contra-entry stock reversal melalui StockMutationService::reverseTransaction().
 */
class SaleCancellationService
{
    public function __construct(
        protected StockMutationService $stockMutationService
    ) {}

    /**
     * Membatalkan Bon berstatus posted beserta pembalikan stok seluruh item goods secara atomik.
     *
     * @throws InvalidArgumentException
     * @throws InvalidSaleStateException
     * @throws EmptySaleException
     * @throws CannotCancelBilledSaleException
     * @throws InvalidMutationStateException
     * @throws CannotReverseReversalException
     * @throws AlreadyReversedException
     */
    public function cancelSale(int $saleId, string $reason, User $user): Sale
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Alasan pembatalan transaksi (cancellation_reason) wajib diisi.');
        }

        return DB::transaction(function () use ($saleId, $trimmedReason, $user) {
            // 1. Kunci baris header transaksi
            $sale = Sale::lockForUpdate()->findOrFail($saleId);

            if ($sale->status !== 'posted') {
                throw new InvalidSaleStateException(
                    "Hanya transaksi berstatus 'posted' yang dapat dibatalkan. Status saat ini: '{$sale->status}'."
                );
            }

            if ($sale->transaction_type !== 'bon') {
                throw new InvalidSaleStateException(
                    "Tipe transaksi '{$sale->transaction_type}' berada di luar ruang lingkup pembatalan MVP Phase 4."
                );
            }

            // 2. Muat dan kunci seluruh item transaksi berurutan id ASC
            $items = $sale->items()
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new EmptySaleException(
                    "Transaksi Bon {$sale->sale_number} tidak memiliki item rincian untuk dibatalkan."
                );
            }

            // 3. Billing Guard: Seluruh item (dan proyeksi header) wajib berstatus unbilled
            $this->assertAllItemsUnbilled($sale, $items);

            // 4. Validasi konsistensi kepemilikan stock_mutation_id per item_type sebelum penguncian
            foreach ($items as $item) {
                if ($item->item_type === 'goods') {
                    if ($item->stock_mutation_id === null) {
                        throw new InvalidSaleStateException(
                            "Item barang '{$item->item_name_snapshot}' pada Bon {$sale->sale_number} tidak memiliki stock_mutation_id yang valid."
                        );
                    }
                } elseif ($item->item_type === 'service') {
                    if ($item->stock_mutation_id !== null) {
                        throw new InvalidSaleStateException(
                            "Item jasa '{$item->item_name_snapshot}' pada Bon {$sale->sale_number} tidak boleh memiliki stock_mutation_id."
                        );
                    }
                } else {
                    throw new InvalidSaleStateException(
                        "Tipe item '{$item->item_type}' tidak valid untuk pembatalan Bon."
                    );
                }
            }

            // 5. Lock Hierarchy untuk item bertipe goods: Level 1 Product ASC -> Level 2 StockMutation ASC
            $goodsItems = $items->where('item_type', 'goods')->values();

            if ($goodsItems->isNotEmpty()) {
                $productIds = $goodsItems->pluck('product_id')->unique()->values()->all();
                sort($productIds, SORT_NUMERIC);

                // Kunci Level 1: Product ASC
                $lockedProducts = Product::withTrashed()
                    ->whereIn('id', $productIds)
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($productIds as $productId) {
                    if (!$lockedProducts->has($productId)) {
                        throw new InvalidSaleStateException(
                            "Master produk [{$productId}] tidak ditemukan saat proses penguncian pembatalan."
                        );
                    }
                }

                $mutationIds = $goodsItems->pluck('stock_mutation_id')->unique()->values()->all();
                sort($mutationIds, SORT_NUMERIC);

                // Kunci Level 2: StockMutation ASC
                $lockedMutations = StockMutation::whereIn('id', $mutationIds)
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $existingReversalIds = StockMutation::whereIn('reversal_of_id', $mutationIds)
                    ->pluck('reversal_of_id')
                    ->flip();

                foreach ($goodsItems as $item) {
                    $mutationId = (int) $item->stock_mutation_id;
                    $mutation = $lockedMutations->get($mutationId);

                    if (!$mutation) {
                        throw new InvalidMutationStateException(
                            "Mutasi stok #{$mutationId} untuk item '{$item->item_name_snapshot}' tidak ditemukan."
                        );
                    }

                    if ($mutation->status !== 'posted') {
                        throw new InvalidMutationStateException(
                            "Mutasi stok #{$mutationId} berstatus '{$mutation->status}' dan tidak dapat dibalik."
                        );
                    }

                    if ($mutation->mutation_type === 'reversal') {
                        throw new CannotReverseReversalException(
                            "Mutasi stok #{$mutationId} bertipe reversal dan tidak dapat dibalik kembali."
                        );
                    }

                    if ($existingReversalIds->has($mutationId)) {
                        throw new AlreadyReversedException(
                            "Mutasi stok #{$mutationId} sudah pernah memiliki contra-entry reversal sebelumnya."
                        );
                    }

                    if (
                        (int) $mutation->product_id !== (int) $item->product_id
                        || $mutation->mutation_type !== 'sale'
                        || $mutation->direction !== 'out'
                        || (int) $mutation->quantity !== (int) $item->quantity
                    ) {
                        throw new InvalidMutationStateException(
                            "Mutasi stok #{$mutationId} tidak konsisten dengan item '{$item->item_name_snapshot}' pada Bon {$sale->sale_number}."
                        );
                    }
                }

                // 6. Eksekusi reversal secara deterministik berurutan product_id ASC, stock_mutation_id ASC
                $orderedGoodsItems = $goodsItems->sort(function (SaleItem $a, SaleItem $b) {
                    return [$a->product_id, $a->stock_mutation_id] <=> [$b->product_id, $b->stock_mutation_id];
                })->values();

                $reversalReason = "Pembatalan Bon {$sale->sale_number}: {$trimmedReason}";

                foreach ($orderedGoodsItems as $item) {
                    $this->stockMutationService->reverseTransaction(
                        (int) $item->stock_mutation_id,
                        $reversalReason,
                        $user
                    );
                }
            }

            // 7. Perbarui status header hanya setelah seluruh reversal stok berhasil
            $sale->status              = 'cancelled';
            $sale->cancelled_at        = now();
            $sale->cancelled_by        = $user->id;
            $sale->cancellation_reason = $trimmedReason;
            $sale->save();

            return $sale->fresh(['items', 'branch', 'workUnit']);
        }, 3);
    }

    /**
     * Memastikan seluruh rincian item dan header masih berstatus unbilled.
     *
     * @param \Illuminate\Support\Collection<int, SaleItem> $items
     *
     * @throws CannotCancelBilledSaleException
     */
    private function assertAllItemsUnbilled(Sale $sale, $items): void
    {
        if (in_array($sale->billing_status, ['billed', 'partially_billed'], true)) {
            throw new CannotCancelBilledSaleException(
                "Transaksi Bon {$sale->sale_number} berstatus penagihan '{$sale->billing_status}' dan tidak dapat dibatalkan."
            );
        }

        if ($sale->billing_status !== 'unbilled') {
            $statusLabel = $sale->billing_status ?? 'null';
            throw new CannotCancelBilledSaleException(
                "Transaksi Bon {$sale->sale_number} tidak dapat dibatalkan karena status penagihan header bernilai '{$statusLabel}', bukan 'unbilled'."
            );
        }

        foreach ($items as $item) {
            if ($item->billing_status !== 'unbilled') {
                $itemStatusLabel = $item->billing_status ?? 'null';
                throw new CannotCancelBilledSaleException(
                    "Transaksi Bon {$sale->sale_number} tidak dapat dibatalkan karena item '{$item->item_name_snapshot}' " .
                    "berstatus penagihan '{$itemStatusLabel}' (bukan 'unbilled'). Batalkan tagihan di modul Billing terlebih dahulu."
                );
            }
        }
    }
}

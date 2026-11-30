<?php

namespace App\Services;

use App\Exceptions\EmptySaleException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\InvalidSaleStateException;
use App\Exceptions\InvalidWorkUnitBranchException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\Concerns\ParsesStrictSaleDates;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Service pembukuan (posting) transaksi Bon Unit Kerja BNI secara atomik.
 *
 * Bertindak sebagai pemilik batas transaksi database terluar (DB::transaction(..., 3)),
 * mengorkestrasi validasi kondisional Bon, konsistensi timestamp, penguncian Product ASC,
 * finalisasi snapshot & kalkulasi BCMath, alokasi sale_number, dan integrasi StockMutationService.
 */
class SalePostingService
{
    use ParsesStrictSaleDates;

    public function __construct(
        protected SaleNumberService $saleNumberService,
        protected SaleFinancialCalculator $calculator,
        protected StockMutationService $stockMutationService
    ) {}

    /**
     * Memposting transaksi Bon berstatus draft menjadi posted dan memotong stok fisik.
     *
     * @throws InvalidSaleStateException
     * @throws InvalidWorkUnitBranchException
     * @throws EmptySaleException
     * @throws InactiveProductException
     * @throws InvalidProductTypeException
     * @throws InvalidArgumentException
     */
    public function postSale(int $saleId, array $payload, User $user): Sale
    {
        return DB::transaction(function () use ($saleId, $payload, $user) {
            // 1. Kunci baris header transaksi
            $sale = Sale::lockForUpdate()->findOrFail($saleId);

            if ($sale->status !== 'draft') {
                throw new InvalidSaleStateException(
                    "Hanya transaksi berstatus 'draft' yang dapat diposting. Status saat ini: '{$sale->status}'."
                );
            }

            if ($sale->transaction_type !== 'bon') {
                throw new InvalidSaleStateException(
                    "Tipe transaksi '{$sale->transaction_type}' berada di luar ruang lingkup posting MVP Phase 4."
                );
            }

            // 2. Validasi kondisional data Bon (Branch aktif, WorkUnit aktif & cocok Branch, PIC non-empty)
            $branchId = array_key_exists('branch_id', $payload) ? $payload['branch_id'] : $sale->branch_id;
            $workUnitId = array_key_exists('work_unit_id', $payload) ? $payload['work_unit_id'] : $sale->work_unit_id;
            $picRaw = array_key_exists('pic_name', $payload) ? $payload['pic_name'] : $sale->pic_name;

            $branch = $this->resolveActiveBranch($branchId);
            $workUnit = $this->resolveActiveWorkUnit($workUnitId);

            if ((int) $workUnit->branch_id !== (int) $branch->id) {
                throw new InvalidWorkUnitBranchException(
                    "Unit Kerja '{$workUnit->name}' tidak terdaftar di Cabang '{$branch->name}'."
                );
            }

            $picName = is_string($picRaw) ? trim($picRaw) : '';
            if ($picName === '') {
                throw new InvalidArgumentException('Nama penanggung jawab (pic_name) wajib diisi saat posting Bon.');
            }

            $sale->branch_id = $branch->id;
            $sale->work_unit_id = $workUnit->id;
            $sale->pic_name = $picName;

            // 3. Validasi transaction_date & transaction_at (TBD-15: dilarang fallback now() atau default 00:00:00)
            $transactionDateRaw = array_key_exists('transaction_date', $payload)
                ? $payload['transaction_date']
                : $sale->transaction_date;
            $transactionDate = $this->parseRequiredDate($transactionDateRaw);

            $transactionAtRaw = array_key_exists('transaction_at', $payload)
                ? $payload['transaction_at']
                : $sale->transaction_at;
            $transactionAt = $this->parseRequiredDateTime($transactionAtRaw);

            if ($transactionAt->toDateString() !== $transactionDate->toDateString()) {
                throw new InvalidArgumentException(
                    "Tanggal pada transaction_at ({$transactionAt->toDateString()}) harus identik dengan transaction_date ({$transactionDate->toDateString()})."
                );
            }

            $sale->transaction_date = $transactionDate->toDateString();
            $sale->transaction_at = $transactionAt;

            // 4. Ambil item & kunci seluruh Product secara pesimistik berurutan product_id ASC
            $items = $sale->items()->orderBy('id', 'asc')->get();
            if ($items->isEmpty()) {
                throw new EmptySaleException('Transaksi Bon tidak memiliki rincian barang/jasa untuk diposting.');
            }

            $productIds = $items->pluck('product_id')->unique()->values()->all();
            sort($productIds, SORT_NUMERIC);

            $lockedProducts = Product::withTrashed()
                ->with('unit')
                ->whereIn('id', $productIds)
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 5. Validasi master produk, finalisasi snapshot item & hitung kalkulasi finansial via BCMath
            $preparedFinancialInputs = [];

            foreach ($items as $item) {
                $product = $lockedProducts->get($item->product_id);

                if (!$product || $product->trashed() || !$product->is_active) {
                    throw new InactiveProductException(
                        "Produk [{$item->product_id}] tidak ditemukan, tidak aktif, atau telah dihapus."
                    );
                }

                if (!$product->unit) {
                    throw new InvalidArgumentException(
                        "Produk [{$product->id}] tidak memiliki satuan dasar yang valid."
                    );
                }

                if ($item->item_type !== $product->type) {
                    throw new InvalidProductTypeException(
                        "Tipe produk '{$product->name}' pada master ({$product->type}) tidak konsisten dengan item draft ({$item->item_type})."
                    );
                }

                $preparedFinancialInputs[] = [
                    'quantity'          => $item->quantity,
                    'selling_price'     => $item->selling_price,
                    'cooperative_price' => $item->cooperative_price,
                ];
            }

            $totals = $this->calculator->calculateHeaderTotals($preparedFinancialInputs);

            // 6. Alokasi nomor Bon resmi melalui SaleNumberService dalam transaksi yang sama
            $sale->sale_number = $this->saleNumberService->generateNextNumber(
                $sale->transaction_type,
                $transactionDate
            );

            // 7. Finalisasi snapshot item & terbitkan mutasi stok untuk produk bertipe goods
            foreach ($items as $index => $item) {
                $product = $lockedProducts->get($item->product_id);
                $calculatedItem = $totals['items'][$index];

                $item->item_type                  = $product->type;
                $item->item_name_snapshot         = $product->name;
                $item->item_code_snapshot         = $product->code;
                $item->unit_id                    = $product->unit_id;
                $item->unit_name_snapshot         = $product->unit->name;
                $item->fee_amount                 = $calculatedItem['fee_amount'];
                $item->subtotal_selling_price     = $calculatedItem['subtotal_selling_price'];
                $item->subtotal_cooperative_price = $calculatedItem['subtotal_cooperative_price'];
                $item->subtotal_fee               = $calculatedItem['subtotal_fee'];
                $item->billing_status             = 'unbilled';

                if ($product->type === 'goods') {
                    $mutation = $this->stockMutationService->postSingleMutation([
                        'product_id'       => $item->product_id,
                        'direction'        => 'out',
                        'mutation_type'    => 'sale',
                        'quantity'         => $item->quantity,
                        'reference_number' => $sale->sale_number,
                        'transaction_at'   => $sale->transaction_at,
                        'notes'            => "Bon Unit BNI: {$sale->sale_number} - Item: {$item->item_name_snapshot}",
                    ], $user);

                    $item->stock_mutation_id = $mutation->id;
                } else {
                    $item->stock_mutation_id = null;
                }

                $item->save();
            }

            // 8. Finalisasi header transaksi Bon
            $sale->total_selling_amount     = $totals['total_selling_amount'];
            $sale->total_cooperative_amount = $totals['total_cooperative_amount'];
            $sale->total_fee_amount         = $totals['total_fee_amount'];
            $sale->status                   = 'posted';
            $sale->billing_status           = 'unbilled';
            $sale->posted_at                = now();
            $sale->posted_by                = $user->id;
            $sale->save();

            return $sale->fresh(['items', 'branch', 'workUnit']);
        }, 3);
    }

    private function resolveActiveBranch(mixed $branchId): Branch
    {
        if (!is_int($branchId) && !(is_string($branchId) && ctype_digit($branchId))) {
            throw new InvalidArgumentException('Cabang BNI (branch_id) wajib dipilih sebelum posting.');
        }

        $branch = Branch::where('id', (int) $branchId)
            ->where('is_active', true)
            ->first();

        if (!$branch) {
            throw new InvalidArgumentException("Cabang BNI [{$branchId}] tidak ditemukan atau berstatus nonaktif.");
        }

        return $branch;
    }

    private function resolveActiveWorkUnit(mixed $workUnitId): WorkUnit
    {
        if (!is_int($workUnitId) && !(is_string($workUnitId) && ctype_digit($workUnitId))) {
            throw new InvalidArgumentException('Unit Kerja BNI (work_unit_id) wajib dipilih sebelum posting.');
        }

        $workUnit = WorkUnit::where('id', (int) $workUnitId)
            ->where('is_active', true)
            ->first();

        if (!$workUnit) {
            throw new InvalidArgumentException("Unit Kerja BNI [{$workUnitId}] tidak ditemukan atau berstatus nonaktif.");
        }

        return $workUnit;
    }

    private function parseRequiredDate(mixed $value): Carbon
    {
        return $this->parseStrictDate($value, 'transaction_date');
    }

    private function parseRequiredDateTime(mixed $value): Carbon
    {
        return $this->parseStrictDateTime($value, 'transaction_at', true);
    }
}


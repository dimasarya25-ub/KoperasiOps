<?php

namespace App\Services;

use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidSaleStateException;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\Concerns\ParsesStrictSaleDates;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Service manajemen siklus hidup transaksi Bon berstatus draft.
 *
 * Mengelola pembuatan, pembaruan header, manajemen item draft, kalkulasi ulang
 * total header via SaleFinancialCalculator, serta penghapusan draft secara atomik.
 */
class SaleDraftService
{
    use ParsesStrictSaleDates;

    public function __construct(
        protected SaleFinancialCalculator $calculator
    ) {}

    /**
     * Membuat transaksi Bon baru berstatus draft tanpa nomor resmi maupun sequence.
     *
     * @throws InvalidArgumentException
     */
    public function createDraft(array $payload, User $user): Sale
    {
        if (array_key_exists('items', $payload) && !is_array($payload['items'])) {
            throw new InvalidArgumentException('Field items harus berupa array apabila disertakan.');
        }

        $transactionDate = $this->parseRequiredDate($payload['transaction_date'] ?? null, 'transaction_date');
        $transactionAt = array_key_exists('transaction_at', $payload)
            ? $this->parseOptionalDateTime($payload['transaction_at'], 'transaction_at')
            : null;

        $branchId = $this->resolveOptionalBranchId($payload['branch_id'] ?? null);
        $workUnitId = $this->resolveOptionalWorkUnitId($payload['work_unit_id'] ?? null);

        return DB::transaction(function () use ($payload, $user, $transactionDate, $transactionAt, $branchId, $workUnitId) {
            $sale = Sale::create([
                'sale_number'              => null,
                'physical_bon_number'      => $this->normalizeOptionalString($payload['physical_bon_number'] ?? null),
                'transaction_type'         => 'bon',
                'branch_id'                => $branchId,
                'work_unit_id'             => $workUnitId,
                'pic_name'                 => $this->normalizeOptionalString($payload['pic_name'] ?? null),
                'customer_name'            => null,
                'transaction_date'         => $transactionDate->toDateString(),
                'transaction_at'           => $transactionAt,
                'status'                   => 'draft',
                'billing_status'           => null,
                'total_selling_amount'     => '0.00',
                'total_cooperative_amount' => '0.00',
                'total_fee_amount'         => '0.00',
                'notes'                    => $this->normalizeOptionalString($payload['notes'] ?? null),
                'created_by'               => $user->id,
                'posted_by'                => null,
                'posted_at'                => null,
                'cancelled_by'             => null,
                'cancelled_at'             => null,
                'cancellation_reason'      => null,
            ]);

            if (array_key_exists('items', $payload) && $payload['items'] !== []) {
                foreach ($payload['items'] as $itemPayload) {
                    if (!is_array($itemPayload)) {
                        throw new InvalidArgumentException('Setiap entri pada daftar items harus berupa array.');
                    }
                    $this->insertDraftItem($sale, $itemPayload);
                }

                $this->recalculateHeaderTotals($sale);
            }

            return $sale->fresh(['items']);
        });
    }

    /**
     * Memperbarui data header Bon selama status masih draft.
     *
     * @throws InvalidSaleStateException
     * @throws InvalidArgumentException
     */
    public function updateDraft(int $saleId, array $payload, User $user): Sale
    {
        return DB::transaction(function () use ($saleId, $payload) {
            $sale = Sale::lockForUpdate()->findOrFail($saleId);
            $this->assertDraftStatus($sale);

            if (array_key_exists('transaction_date', $payload)) {
                $sale->transaction_date = $this->parseRequiredDate($payload['transaction_date'], 'transaction_date')->toDateString();
            }

            if (array_key_exists('transaction_at', $payload)) {
                $sale->transaction_at = $this->parseOptionalDateTime($payload['transaction_at'], 'transaction_at');
            }

            if (array_key_exists('physical_bon_number', $payload)) {
                $sale->physical_bon_number = $this->normalizeOptionalString($payload['physical_bon_number']);
            }

            if (array_key_exists('branch_id', $payload)) {
                $sale->branch_id = $this->resolveOptionalBranchId($payload['branch_id']);
            }

            if (array_key_exists('work_unit_id', $payload)) {
                $sale->work_unit_id = $this->resolveOptionalWorkUnitId($payload['work_unit_id']);
            }

            if (array_key_exists('pic_name', $payload)) {
                $sale->pic_name = $this->normalizeOptionalString($payload['pic_name']);
            }

            if (array_key_exists('notes', $payload)) {
                $sale->notes = $this->normalizeOptionalString($payload['notes']);
            }

            // Tegakkan invariant status draft
            $sale->status = 'draft';
            $sale->sale_number = null;
            $sale->billing_status = null;
            $sale->posted_at = null;
            $sale->posted_by = null;
            $sale->save();

            return $sale->fresh(['items']);
        });
    }

    /**
     * Menambahkan item baru ke draft Bon dan menghitung ulang total header.
     *
     * @throws InvalidSaleStateException
     * @throws InactiveProductException
     * @throws InvalidArgumentException
     */
    public function addItem(int $saleId, array $itemPayload, User $user): SaleItem
    {
        return DB::transaction(function () use ($saleId, $itemPayload) {
            $sale = Sale::lockForUpdate()->findOrFail($saleId);
            $this->assertDraftStatus($sale);

            $item = $this->insertDraftItem($sale, $itemPayload);
            $this->recalculateHeaderTotals($sale);

            return $item->fresh();
        });
    }

    /**
     * Memperbarui item milik draft Bon dan menghitung ulang subtotal serta total header.
     *
     * @throws InvalidSaleStateException
     * @throws InactiveProductException
     * @throws InvalidArgumentException
     */
    public function updateItem(int $saleId, int $itemId, array $itemPayload, User $user): SaleItem
    {
        return DB::transaction(function () use ($saleId, $itemId, $itemPayload) {
            $sale = Sale::lockForUpdate()->findOrFail($saleId);
            $this->assertDraftStatus($sale);

            $item = SaleItem::where('sale_id', $sale->id)
                ->lockForUpdate()
                ->findOrFail($itemId);

            $productId = array_key_exists('product_id', $itemPayload)
                ? $itemPayload['product_id']
                : $item->product_id;

            $product = $this->resolveActiveProduct($productId);

            if ($product->id !== $item->product_id) {
                $duplicateExists = $sale->items()
                    ->where('product_id', $product->id)
                    ->where('id', '!=', $item->id)
                    ->exists();

                if ($duplicateExists) {
                    throw new InvalidArgumentException(
                        "Produk '{$product->name}' sudah terdaftar pada baris lain dalam draft Bon ini."
                    );
                }
            }

            $quantity = array_key_exists('quantity', $itemPayload)
                ? $itemPayload['quantity']
                : $item->quantity;

            $sellingPrice = array_key_exists('selling_price', $itemPayload)
                ? $itemPayload['selling_price']
                : $item->selling_price;

            $cooperativePrice = array_key_exists('cooperative_price', $itemPayload)
                ? $itemPayload['cooperative_price']
                : $item->cooperative_price;

            $calculated = $this->calculator->calculateItem($quantity, $sellingPrice, $cooperativePrice);

            $item->product_id                 = $product->id;
            $item->unit_id                    = $product->unit_id;
            $item->item_type                  = $product->type;
            $item->item_name_snapshot         = $product->name;
            $item->item_code_snapshot         = $product->code;
            $item->unit_name_snapshot         = $product->unit->name;
            $item->quantity                   = (int) $calculated['quantity'];
            $item->selling_price              = $calculated['selling_price'];
            $item->cooperative_price          = $calculated['cooperative_price'];
            $item->fee_amount                 = $calculated['fee_amount'];
            $item->subtotal_selling_price     = $calculated['subtotal_selling_price'];
            $item->subtotal_cooperative_price = $calculated['subtotal_cooperative_price'];
            $item->subtotal_fee               = $calculated['subtotal_fee'];
            $item->billing_status             = null;
            $item->stock_mutation_id          = null;

            if (array_key_exists('notes', $itemPayload)) {
                $item->notes = $this->normalizeOptionalString($itemPayload['notes']);
            }

            $item->save();

            $this->recalculateHeaderTotals($sale);

            return $item->fresh();
        });
    }

    /**
     * Menghapus satu item dari draft Bon dan menghitung ulang total header.
     *
     * @throws InvalidSaleStateException
     */
    public function removeItem(int $saleId, int $itemId, User $user): Sale
    {
        return DB::transaction(function () use ($saleId, $itemId) {
            $sale = Sale::lockForUpdate()->findOrFail($saleId);
            $this->assertDraftStatus($sale);

            $item = SaleItem::where('sale_id', $sale->id)
                ->lockForUpdate()
                ->findOrFail($itemId);

            $item->delete();

            $this->recalculateHeaderTotals($sale);

            return $sale->fresh(['items']);
        });
    }

    /**
     * Menghapus draft Bon beserta seluruh item anaknya secara atomik (children lalu parent).
     *
     * @throws InvalidSaleStateException
     */
    public function deleteDraft(int $saleId, User $user): void
    {
        DB::transaction(function () use ($saleId) {
            $sale = Sale::lockForUpdate()->findOrFail($saleId);
            $this->assertDraftStatus($sale);

            // Hapus children terlebih dahulu sesuai FK restrictOnDelete
            $sale->items()->lockForUpdate()->get()->each(function (SaleItem $item) {
                $item->delete();
            });

            $sale->delete();
        });
    }

    /**
     * Membuat baris SaleItem baru pada draft Bon.
     */
    private function insertDraftItem(Sale $sale, array $itemPayload): SaleItem
    {
        if (
            !array_key_exists('product_id', $itemPayload) ||
            !array_key_exists('quantity', $itemPayload) ||
            !array_key_exists('selling_price', $itemPayload) ||
            !array_key_exists('cooperative_price', $itemPayload)
        ) {
            throw new InvalidArgumentException(
                'Item wajib memiliki product_id, quantity, selling_price, dan cooperative_price.'
            );
        }

        $product = $this->resolveActiveProduct($itemPayload['product_id']);

        if ($sale->items()->where('product_id', $product->id)->exists()) {
            throw new InvalidArgumentException(
                "Produk '{$product->name}' sudah terdaftar dalam draft Bon ini."
            );
        }

        $calculated = $this->calculator->calculateItem(
            $itemPayload['quantity'],
            $itemPayload['selling_price'],
            $itemPayload['cooperative_price']
        );

        return SaleItem::create([
            'sale_id'                    => $sale->id,
            'product_id'                 => $product->id,
            'unit_id'                    => $product->unit_id,
            'item_type'                  => $product->type,
            'item_name_snapshot'         => $product->name,
            'item_code_snapshot'         => $product->code,
            'unit_name_snapshot'         => $product->unit->name,
            'quantity'                   => (int) $calculated['quantity'],
            'selling_price'              => $calculated['selling_price'],
            'cooperative_price'          => $calculated['cooperative_price'],
            'fee_amount'                 => $calculated['fee_amount'],
            'subtotal_selling_price'     => $calculated['subtotal_selling_price'],
            'subtotal_cooperative_price' => $calculated['subtotal_cooperative_price'],
            'subtotal_fee'               => $calculated['subtotal_fee'],
            'billing_status'             => null,
            'stock_mutation_id'          => null,
            'notes'                      => $this->normalizeOptionalString($itemPayload['notes'] ?? null),
        ]);
    }

    /**
     * Menghitung ulang total header Bon dari seluruh item miliknya via SaleFinancialCalculator.
     */
    private function recalculateHeaderTotals(Sale $sale): void
    {
        $items = $sale->items()->get();
        $totals = $this->calculator->calculateHeaderTotals($items);

        $sale->total_selling_amount     = $totals['total_selling_amount'];
        $sale->total_cooperative_amount = $totals['total_cooperative_amount'];
        $sale->total_fee_amount         = $totals['total_fee_amount'];
        $sale->save();
    }

    /**
     * Memastikan transaksi masih berstatus draft.
     *
     * @throws InvalidSaleStateException
     */
    private function assertDraftStatus(Sale $sale): void
    {
        if ($sale->status !== 'draft') {
            throw new InvalidSaleStateException(
                "Transaksi dengan status '{$sale->status}' tidak dapat diubah atau dihapus melalui SaleDraftService."
            );
        }

        if ($sale->transaction_type !== 'bon') {
            throw new InvalidSaleStateException(
                "Tipe transaksi '{$sale->transaction_type}' berada di luar ruang lingkup draft MVP Phase 4."
            );
        }
    }

    /**
     * Mengambil produk aktif beserta satuannya.
     *
     * @throws InactiveProductException
     * @throws InvalidArgumentException
     */
    private function resolveActiveProduct(mixed $productId): Product
    {
        if (!is_int($productId) && !(is_string($productId) && ctype_digit($productId))) {
            throw new InvalidArgumentException('product_id tidak valid.');
        }

        $product = Product::withTrashed()
            ->with('unit')
            ->find($productId);

        if (!$product || $product->trashed() || !$product->is_active) {
            throw new InactiveProductException("Produk [{$productId}] tidak ditemukan, nonaktif, atau telah dihapus.");
        }

        if (!$product->unit) {
            throw new InvalidArgumentException("Produk [{$product->id}] tidak memiliki satuan dasar yang valid.");
        }

        return $product;
    }

    private function resolveOptionalBranchId(mixed $branchId): ?int
    {
        if ($branchId === null || $branchId === '') {
            return null;
        }

        if (!is_int($branchId) && !(is_string($branchId) && ctype_digit($branchId))) {
            throw new InvalidArgumentException('branch_id tidak valid.');
        }

        return Branch::findOrFail((int) $branchId)->id;
    }

    private function resolveOptionalWorkUnitId(mixed $workUnitId): ?int
    {
        if ($workUnitId === null || $workUnitId === '') {
            return null;
        }

        if (!is_int($workUnitId) && !(is_string($workUnitId) && ctype_digit($workUnitId))) {
            throw new InvalidArgumentException('work_unit_id tidak valid.');
        }

        return WorkUnit::findOrFail((int) $workUnitId)->id;
    }

    private function parseRequiredDate(mixed $value, string $fieldName): Carbon
    {
        return $this->parseStrictDate($value, $fieldName);
    }

    private function parseOptionalDateTime(mixed $value, string $fieldName): ?Carbon
    {
        return $this->parseStrictDateTime($value, $fieldName, false);
    }

    private function normalizeOptionalString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}


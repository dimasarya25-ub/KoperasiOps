<?php

namespace App\Services;

use App\Exceptions\InvalidInvoiceStateException;
use App\Exceptions\InvoiceBranchMismatchException;
use App\Exceptions\SaleItemAlreadyClaimedException;
use App\Exceptions\StaleInvoiceCandidateException;
use App\Models\Branch;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use App\Services\Concerns\ParsesStrictSaleDates;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Domain service pengelolaan draft invoice Phase 5 (Whole-Bon Billing).
 *
 * Aturan utama:
 * - Hanya beroperasi pada invoice berstatus 'draft' (menolak 'issued' dan 'cancelled')
 * - Penambahan dan penghapusan dilakukan per Bon utuh (seluruh SaleItem ikut bersama)
 * - Dilarang menggabungkan Bon lintas cabang (1 Invoice = 1 Cabang)
 * - Draft TIDAK mengunci SaleItem dan active_sale_item_id selalu NULL
 * - Data Bon sumber (sales & sale_items) tidak pernah dimutasi selama draft
 * - Nilai cooperative_price / subtotal_cooperative_price / total_cooperative_amount
 *   yang bernilai NULL tetap dipertahankan sebagai NULL
 */
class InvoiceDraftService
{
    use ParsesStrictSaleDates;

    public function __construct(
        protected InvoiceFinancialCalculator $calculator
    ) {}

    /**
     * Membuat draft invoice baru tanpa nomor resmi dan tanpa mengunci SaleItem.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createDraft(array $payload, User $user): Invoice
    {
        if (array_key_exists('sale_ids', $payload) && !is_array($payload['sale_ids'])) {
            throw new InvalidArgumentException('Field sale_ids harus berupa array apabila disertakan.');
        }

        $branch = $this->resolveActiveBranch($payload['branch_id'] ?? null);
        $invoiceDate = $this->parseStrictDate($payload['invoice_date'] ?? null, 'invoice_date');
        [$periodStart, $periodEnd] = $this->parseOptionalPeriodRange(
            $payload['period_start'] ?? null,
            $payload['period_end'] ?? null
        );

        return DB::transaction(function () use ($payload, $user, $branch, $invoiceDate, $periodStart, $periodEnd): Invoice {
            $invoice = Invoice::create([
                'invoice_number'           => null,
                'document_year'            => null,
                'branch_id'                => $branch->id,
                'branch_name_snapshot'     => $branch->name,
                'branch_code_snapshot'     => $branch->code,
                'invoice_date'             => $invoiceDate->toDateString(),
                'period_start'             => $periodStart,
                'period_end'               => $periodEnd,
                'subject'                  => $this->normalizeOptionalString($payload['subject'] ?? null),
                'status'                   => 'draft',
                'payment_status'           => null,
                'total_selling_amount'     => '0.00',
                'total_cooperative_amount' => null,
                'total_fee_amount'         => '0.00',
                'notes'                    => $this->normalizeOptionalString($payload['notes'] ?? null),
                'created_by'               => $user->id,
                'issued_by'                => null,
                'issued_at'                => null,
                'cancelled_by'             => null,
                'cancelled_at'             => null,
                'cancellation_reason'      => null,
            ]);

            $saleIds = $payload['sale_ids'] ?? [];
            if ($saleIds !== []) {
                $this->attachWholeSalesToDraft($invoice, $saleIds);
                $this->recalculateHeaderTotals($invoice);
            }

            return $this->loadDraftRelations($invoice);
        }, 3);
    }

    /**
     * Melanjutkan dan memperbarui metadata header draft invoice (khusus status draft).
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws InvalidInvoiceStateException
     * @throws InvoiceBranchMismatchException
     */
    public function updateDraft(int $invoiceId, array $payload, User $user): Invoice
    {
        return DB::transaction(function () use ($invoiceId, $payload): Invoice {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoiceId);
            $this->assertDraftStatus($invoice);

            if (array_key_exists('branch_id', $payload)) {
                $newBranch = $this->resolveActiveBranch($payload['branch_id']);
                if ((int) $newBranch->id !== (int) $invoice->branch_id && $invoice->items()->exists()) {
                    throw new InvoiceBranchMismatchException(
                        'Cabang draft invoice tidak dapat diubah selama masih memuat item Bon. Keluarkan seluruh Bon terlebih dahulu.'
                    );
                }

                $invoice->branch_id = $newBranch->id;
                $invoice->branch_name_snapshot = $newBranch->name;
                $invoice->branch_code_snapshot = $newBranch->code;
            }

            if (array_key_exists('invoice_date', $payload)) {
                $invoice->invoice_date = $this->parseStrictDate($payload['invoice_date'], 'invoice_date')->toDateString();
            }

            $rawPeriodStart = array_key_exists('period_start', $payload)
                ? $payload['period_start']
                : $invoice->period_start?->toDateString();
            $rawPeriodEnd = array_key_exists('period_end', $payload)
                ? $payload['period_end']
                : $invoice->period_end?->toDateString();

            [$periodStart, $periodEnd] = $this->parseOptionalPeriodRange($rawPeriodStart, $rawPeriodEnd);
            $invoice->period_start = $periodStart;
            $invoice->period_end = $periodEnd;

            if (array_key_exists('subject', $payload)) {
                $invoice->subject = $this->normalizeOptionalString($payload['subject']);
            }

            if (array_key_exists('notes', $payload)) {
                $invoice->notes = $this->normalizeOptionalString($payload['notes']);
            }

            // Tegakkan invariant status draft
            $invoice->invoice_number = null;
            $invoice->document_year = null;
            $invoice->status = 'draft';
            $invoice->payment_status = null;
            $invoice->issued_by = null;
            $invoice->issued_at = null;
            $invoice->cancelled_by = null;
            $invoice->cancelled_at = null;
            $invoice->cancellation_reason = null;
            $invoice->save();

            return $this->loadDraftRelations($invoice);
        }, 3);
    }

    /**
     * Menambahkan satu atau beberapa Bon utuh dari cabang yang sama ke dalam draft invoice.
     *
     * @param  array<int, int|string>  $saleIds
     *
     * @throws InvalidInvoiceStateException
     * @throws InvoiceBranchMismatchException
     * @throws StaleInvoiceCandidateException
     * @throws SaleItemAlreadyClaimedException
     * @throws InvalidArgumentException
     */
    public function addSales(int $invoiceId, array $saleIds, User $user): Invoice
    {
        if ($saleIds === []) {
            throw new InvalidArgumentException('Minimal pilih satu Bon (sale_ids) untuk ditambahkan ke draft invoice.');
        }

        return DB::transaction(function () use ($invoiceId, $saleIds): Invoice {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoiceId);
            $this->assertDraftStatus($invoice);

            $this->attachWholeSalesToDraft($invoice, $saleIds);
            $this->recalculateHeaderTotals($invoice);

            return $this->loadDraftRelations($invoice);
        }, 3);
    }

    /**
     * Mengeluarkan satu Bon secara utuh (seluruh baris itemnya) dari draft invoice.
     *
     * @throws InvalidInvoiceStateException
     * @throws InvalidArgumentException
     */
    public function removeSale(int $invoiceId, int $saleId, User $user): Invoice
    {
        return DB::transaction(function () use ($invoiceId, $saleId): Invoice {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoiceId);
            $this->assertDraftStatus($invoice);

            $items = $invoice->items()
                ->where('sale_id', $saleId)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw new InvalidArgumentException("Bon [{$saleId}] tidak terdaftar pada draft invoice ini.");
            }

            foreach ($items as $item) {
                $item->delete();
            }

            $this->recalculateHeaderTotals($invoice);

            return $this->loadDraftRelations($invoice);
        }, 3);
    }

    /**
     * Menghapus draft invoice secara aman (children terlebih dahulu lalu header).
     * Tidak pernah menyentuh data Bon sumber maupun invoice issued/cancelled.
     *
     * @throws InvalidInvoiceStateException
     */
    public function deleteDraft(int $invoiceId, User $user): void
    {
        DB::transaction(function () use ($invoiceId): void {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoiceId);
            $this->assertDraftStatus($invoice);

            // Hapus seluruh children terlebih dahulu sesuai FK restrictOnDelete
            $invoice->items()->lockForUpdate()->get()->each(function (InvoiceItem $item): void {
                $item->delete();
            });

            $invoice->delete();
        }, 3);
    }

    /**
     * Menyalin seluruh SaleItem dari daftar Bon utuh ke invoice_items pada draft.
     *
     * @param  array<int, mixed>  $rawSaleIds
     */
    private function attachWholeSalesToDraft(Invoice $invoice, array $rawSaleIds): void
    {
        $saleIds = $this->normalizeDistinctSaleIds($rawSaleIds);

        // Cek apakah ada Bon yang sudah terdaftar pada draft ini untuk mencegah duplikasi
        $existingSaleIds = $invoice->items()
            ->whereIn('sale_id', $saleIds)
            ->pluck('sale_id')
            ->unique()
            ->map(fn ($id) => (int) $id)
            ->all();

        if ($existingSaleIds !== []) {
            $firstDup = $existingSaleIds[0];
            throw new InvalidArgumentException("Bon [{$firstDup}] sudah terdaftar di dalam draft invoice ini.");
        }

        // Ambil header Bon beserta relasi unit kerja & seluruh itemnya secara read-only (tanpa mengunci SaleItem)
        $sales = Sale::query()
            ->with([
                'workUnit:id,name',
                'items' => fn ($q) => $q->orderBy('id'),
            ])
            ->whereIn('id', $saleIds)
            ->orderBy('id', 'asc')
            ->get()
            ->keyBy('id');

        foreach ($saleIds as $saleId) {
            /** @var Sale|null $sale */
            $sale = $sales->get($saleId);
            if (!$sale) {
                throw new InvalidArgumentException("Bon [{$saleId}] tidak ditemukan.");
            }

            $this->validateWholeSaleCandidate($invoice, $sale);

            $saleItemIds = $sale->items->pluck('id')->all();

            // Pastikan tidak ada duplikasi item pada draft yang sama maupun klaim aktif dari invoice issued lain
            $duplicateItemExists = $invoice->items()
                ->whereIn('sale_item_id', $saleItemIds)
                ->exists();
            if ($duplicateItemExists) {
                throw new InvalidArgumentException(
                    "Sebagian item dari Bon [{$sale->sale_number}] sudah terdaftar di dalam draft invoice ini."
                );
            }

            $activeClaimExists = InvoiceItem::query()
                ->whereIn('active_sale_item_id', $saleItemIds)
                ->exists();
            if ($activeClaimExists) {
                $label = $sale->sale_number ?: "#{$sale->id}";
                throw new SaleItemAlreadyClaimedException(
                    "Bon [{$label}] sudah diklaim aktif oleh invoice lain yang telah diterbitkan."
                );
            }

            foreach ($sale->items as $saleItem) {
                $financialSnapshot = $this->calculator->mapSaleItemSnapshot($saleItem);

                InvoiceItem::create([
                    'invoice_id'                 => $invoice->id,
                    'sale_id'                    => $sale->id,
                    'sale_item_id'               => $saleItem->id,
                    'active_sale_item_id'        => null, // Wajib NULL selama status draft
                    'work_unit_id'               => $sale->work_unit_id,
                    'sale_number_snapshot'       => $sale->sale_number,
                    'transaction_date_snapshot'  => $sale->transaction_date->toDateString(),
                    'work_unit_name_snapshot'    => $sale->workUnit?->name,
                    'item_type'                  => $saleItem->item_type,
                    'item_name_snapshot'         => $saleItem->item_name_snapshot,
                    'item_code_snapshot'         => $saleItem->item_code_snapshot,
                    'unit_name_snapshot'         => $saleItem->unit_name_snapshot,
                    'quantity'                   => $financialSnapshot['quantity'],
                    'selling_price'              => $financialSnapshot['selling_price'],
                    'cooperative_price'          => $financialSnapshot['cooperative_price'],
                    'fee_amount'                 => $financialSnapshot['fee_amount'],
                    'subtotal_selling_price'     => $financialSnapshot['subtotal_selling_price'],
                    'subtotal_cooperative_price' => $financialSnapshot['subtotal_cooperative_price'],
                    'subtotal_fee'               => $financialSnapshot['subtotal_fee'],
                    'notes'                      => $saleItem->notes,
                ]);
            }
        }
    }

    /**
     * Memvalidasi kelayakan Bon utuh terhadap aturan bisnis Whole-Bon dan kesesuaian cabang.
     */
    private function validateWholeSaleCandidate(Invoice $invoice, Sale $sale): void
    {
        $label = $sale->sale_number ?: "Bon #{$sale->id}";

        if ($sale->transaction_type !== 'bon') {
            throw new StaleInvoiceCandidateException(
                "Transaksi [{$label}] bukan bertipe 'bon' sehingga tidak dapat ditagihkan."
            );
        }

        if ($sale->status !== 'posted') {
            throw new StaleInvoiceCandidateException(
                "Bon [{$label}] berstatus '{$sale->status}' (wajib 'posted') sehingga tidak dapat masuk ke draft tagihan."
            );
        }

        if ((int) $sale->branch_id !== (int) $invoice->branch_id || $sale->branch_id === null) {
            throw new InvoiceBranchMismatchException(
                "Bon [{$label}] berasal dari cabang berbeda dan tidak dapat digabungkan ke dalam invoice cabang ini."
            );
        }

        if ($sale->billing_status !== 'unbilled') {
            if ($sale->billing_status === 'billed') {
                throw new SaleItemAlreadyClaimedException(
                    "Bon [{$label}] sudah berstatus 'billed' dan tidak dapat ditagihkan ulang."
                );
            }

            throw new StaleInvoiceCandidateException(
                "Bon [{$label}] memiliki status penagihan '{$sale->billing_status}' (wajib 'unbilled')."
            );
        }

        if ($sale->items->isEmpty()) {
            throw new StaleInvoiceCandidateException(
                "Bon [{$label}] tidak memiliki baris item untuk disalin ke draft invoice."
            );
        }

        $hasNonUnbilledItem = $sale->items->contains(
            fn (SaleItem $item): bool => $item->billing_status !== 'unbilled'
        );

        if ($hasNonUnbilledItem) {
            throw new StaleInvoiceCandidateException(
                "Bon [{$label}] memiliki item yang tidak berstatus 'unbilled' sehingga tidak memenuhi syarat Whole-Bon Billing."
            );
        }
    }

    private function recalculateHeaderTotals(Invoice $invoice): void
    {
        $items = $invoice->items()->get();
        $totals = $this->calculator->calculateHeaderTotals($items);

        $invoice->total_selling_amount = $totals['total_selling_amount'];
        $invoice->total_cooperative_amount = $totals['total_cooperative_amount'];
        $invoice->total_fee_amount = $totals['total_fee_amount'];
        $invoice->save();
    }

    private function loadDraftRelations(Invoice $invoice): Invoice
    {
        return $invoice->fresh([
            'branch',
            'creator',
            'items' => fn ($q) => $q->orderBy('id'),
            'items.sale',
            'items.saleItem',
            'items.workUnit',
        ]);
    }

    private function assertDraftStatus(Invoice $invoice): void
    {
        if ($invoice->status !== 'draft') {
            $label = $invoice->invoice_number ?: "Invoice #{$invoice->id}";
            throw new InvalidInvoiceStateException(
                "{$label} berstatus '{$invoice->status}' sehingga tidak dapat diubah atau dihapus."
            );
        }
    }

    private function resolveActiveBranch(mixed $branchId): Branch
    {
        if (!is_int($branchId) && !(is_string($branchId) && ctype_digit($branchId)) || (int) $branchId < 1) {
            throw new InvalidArgumentException('branch_id tidak valid atau wajib diisi.');
        }

        $branch = Branch::withTrashed()->find((int) $branchId);
        if (!$branch || $branch->trashed() || !$branch->is_active) {
            throw new InvalidArgumentException("Cabang [{$branchId}] tidak ditemukan, nonaktif, atau telah dihapus.");
        }

        return $branch;
    }

    /**
     * @param  array<int, mixed>  $rawSaleIds
     * @return array<int, int>
     */
    private function normalizeDistinctSaleIds(array $rawSaleIds): array
    {
        $normalized = [];

        foreach ($rawSaleIds as $id) {
            if (!is_int($id) && !(is_string($id) && ctype_digit($id)) || (int) $id < 1) {
                throw new InvalidArgumentException('Setiap ID Bon pada sale_ids harus berupa bilangan bulat positif.');
            }

            $intId = (int) $id;
            if (in_array($intId, $normalized, true)) {
                throw new InvalidArgumentException("Terdapat duplikasi Bon [{$intId}] dalam daftar pilihan.");
            }

            $normalized[] = $intId;
        }

        return $normalized;
    }

    /**
     * @return array{0: ?string, 1: ?string}
     */
    private function parseOptionalPeriodRange(mixed $periodStart, mixed $periodEnd): array
    {
        $startStr = ($periodStart === null || (is_string($periodStart) && trim($periodStart) === ''))
            ? null
            : $this->parseStrictDate($periodStart, 'period_start')->toDateString();

        $endStr = ($periodEnd === null || (is_string($periodEnd) && trim($periodEnd) === ''))
            ? null
            : $this->parseStrictDate($periodEnd, 'period_end')->toDateString();

        if ($startStr !== null && $endStr !== null && $startStr > $endStr) {
            throw new InvalidArgumentException('Tanggal awal periode (period_start) tidak boleh lebih besar dari tanggal akhir (period_end).');
        }

        return [$startStr, $endStr];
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


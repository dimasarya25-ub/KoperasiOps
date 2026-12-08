<?php

namespace App\Services;

use App\Exceptions\DuplicateDocumentNumberException;
use App\Exceptions\EmptyInvoiceException;
use App\Exceptions\IncompleteBonSelectionException;
use App\Exceptions\InvalidDocumentSequenceException;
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
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Service penerbitan (issuance) invoice Phase 5 secara atomik dengan aturan Whole-Bon Billing.
 *
 * Catatan desain terkunci:
 * - TBD-04/16 (DECIDED): Whole-Bon Billing — seluruh item Bon wajib masuk dan ditagih utuh.
 * - TBD-P5-B (DECIDED): Alt 3B (Lock-on-Issue) — klaim `active_sale_item_id = sale_item_id` saat issue.
 * - TBD-07 (DECIDED): Manual Document Numbering (`TLA/KSC/001`–`999`) dengan keunikan tahunan
 *   Januari–Desember bersama Surat Pengantar pada `document_number_registries` (`invoice_date` tahun).
 */
class InvoiceIssuanceService
{
    public function __construct(
        protected InvoiceFinancialCalculator $calculator,
        protected DocumentNumberService $documentNumberService,
        protected SaleBillingStatusProjector $billingStatusProjector
    ) {}

    /**
     * Menerbitkan draft invoice menjadi issued secara atomik dalam satu DB transaction.
     *
     * Urutan lock & transaksi deterministik (searah dengan Phase 4 untuk anti-lock-inversion):
     * Invoice -> InvoiceItem (id ASC) -> Sale (id ASC) -> ALL SaleItem milik Bon (id ASC)
     * -> Validasi Whole-Bon -> Validasi & Reservasi Registry Nomor Tahunan -> Klaim SaleItem -> Finalisasi Issued
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws InvalidInvoiceStateException
     * @throws EmptyInvoiceException
     * @throws InvoiceBranchMismatchException
     * @throws IncompleteBonSelectionException
     * @throws StaleInvoiceCandidateException
     * @throws SaleItemAlreadyClaimedException
     * @throws InvalidDocumentSequenceException
     * @throws DuplicateDocumentNumberException
     */
    public function issueInvoice(int $invoiceId, array $payload, User $user): Invoice
    {
        $resolvedYear = null;
        $resolvedFormattedNumber = null;

        try {
            return DB::transaction(function () use ($invoiceId, $payload, $user, &$resolvedYear, &$resolvedFormattedNumber): Invoice {
                // 1. Kunci header invoice dan pastikan berstatus draft
                $invoice = Invoice::lockForUpdate()->findOrFail($invoiceId);

                if ($invoice->status !== 'draft' || $invoice->payment_status !== null) {
                    $label = $invoice->invoice_number ?: "Invoice #{$invoice->id}";
                    throw new InvalidInvoiceStateException(
                        "Hanya invoice berstatus 'draft' yang dapat diterbitkan. {$label} berstatus '{$invoice->status}'."
                    );
                }

                $branch = Branch::withTrashed()->find($invoice->branch_id);
                if (!$branch || $branch->trashed() || !$branch->is_active) {
                    throw new InvalidArgumentException(
                        "Cabang [{$invoice->branch_id}] tidak ditemukan, nonaktif, atau telah dihapus."
                    );
                }

                // 2. Kunci seluruh InvoiceItem berurutan id ASC
                $invoiceItems = $invoice->items()
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                if ($invoiceItems->isEmpty()) {
                    throw new EmptyInvoiceException(
                        'Draft invoice tidak memiliki rincian item Bon untuk diterbitkan.'
                    );
                }

                foreach ($invoiceItems as $invoiceItem) {
                    if ($invoiceItem->active_sale_item_id !== null) {
                        throw new InvalidInvoiceStateException(
                            "Baris draft invoice #{$invoiceItem->id} sudah memiliki active_sale_item_id sebelum penerbitan."
                        );
                    }
                }

                // 3. Kunci seluruh Sale sumber (id ASC) dan SELURUH SaleItem milik Bon tersebut (id ASC)
                $saleIds = $invoiceItems
                    ->pluck('sale_id')
                    ->unique()
                    ->map(fn ($id) => (int) $id)
                    ->sort(SORT_NUMERIC)
                    ->values()
                    ->all();

                $lockedSales = Sale::query()
                    ->whereIn('id', $saleIds)
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                $allLockedSaleItems = SaleItem::query()
                    ->whereIn('sale_id', $saleIds)
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                $lockedSaleItemsById = $allLockedSaleItems->keyBy('id');
                $lockedSaleItemsBySale = $allLockedSaleItems->groupBy('sale_id');
                $invoiceItemsBySale = $invoiceItems->groupBy('sale_id');

                // Pastikan tidak ada InvoiceItem yatim atau mismatch sale_id vs sale_item->sale_id
                foreach ($invoiceItems as $invoiceItem) {
                    if (!$lockedSales->has((int) $invoiceItem->sale_id)) {
                        throw new StaleInvoiceCandidateException(
                            "Bon sumber [{$invoiceItem->sale_id}] untuk item #{$invoiceItem->id} tidak ditemukan."
                        );
                    }

                    /** @var SaleItem|null $sourceItem */
                    $sourceItem = $lockedSaleItemsById->get((int) $invoiceItem->sale_item_id);
                    if (!$sourceItem || (int) $sourceItem->sale_id !== (int) $invoiceItem->sale_id) {
                        throw new IncompleteBonSelectionException(
                            "Referensi item sumber [{$invoiceItem->sale_item_id}] tidak sesuai dengan Bon [{$invoiceItem->sale_id}]."
                        );
                    }
                }

                // 4. Validasi Whole-Bon Billing, kelengkapan 100% item, kelayakan sumber, & anti-double claim
                foreach ($saleIds as $saleId) {
                    /** @var Sale $sale */
                    $sale = $lockedSales->get($saleId);
                    $label = $sale->sale_number ?: "Bon #{$sale->id}";

                    if ($sale->transaction_type !== 'bon') {
                        throw new StaleInvoiceCandidateException(
                            "Transaksi [{$label}] bukan bertipe 'bon' sehingga tidak dapat diterbitkan."
                        );
                    }

                    if ($sale->status !== 'posted') {
                        throw new StaleInvoiceCandidateException(
                            "Bon [{$label}] berstatus '{$sale->status}' (wajib 'posted') sehingga penerbitan ditolak."
                        );
                    }

                    if ($sale->branch_id === null || (int) $sale->branch_id !== (int) $invoice->branch_id) {
                        throw new InvoiceBranchMismatchException(
                            "Bon [{$label}] berasal dari cabang berbeda dari cabang invoice."
                        );
                    }

                    if ($sale->billing_status === 'billed') {
                        throw new SaleItemAlreadyClaimedException(
                            "Bon [{$label}] sudah berstatus 'billed' dan tidak dapat diterbitkan oleh dua invoice."
                        );
                    }

                    if ($sale->billing_status !== 'unbilled') {
                        throw new StaleInvoiceCandidateException(
                            "Bon [{$label}] berstatus penagihan '{$sale->billing_status}' (wajib 'unbilled')."
                        );
                    }

                    $actualItems = $lockedSaleItemsBySale->get($saleId, collect());
                    if ($actualItems->isEmpty()) {
                        throw new StaleInvoiceCandidateException(
                            "Bon [{$label}] tidak memiliki item sumber untuk diterbitkan."
                        );
                    }

                    $actualSaleItemIds = $actualItems
                        ->pluck('id')
                        ->map(fn ($id) => (int) $id)
                        ->sort(SORT_NUMERIC)
                        ->values()
                        ->all();

                    $draftSaleItemIds = $invoiceItemsBySale
                        ->get($saleId, collect())
                        ->pluck('sale_item_id')
                        ->map(fn ($id) => (int) $id)
                        ->sort(SORT_NUMERIC)
                        ->values()
                        ->all();

                    // Wajib mencakup 100% seluruh item Bon secara utuh tanpa sisa maupun duplikasi
                    if ($draftSaleItemIds !== $actualSaleItemIds) {
                        throw new IncompleteBonSelectionException(
                            "Bon [{$label}] tidak lengkap 100% di dalam draft invoice (melanggar aturan Whole-Bon Billing)."
                        );
                    }

                    foreach ($actualItems as $saleItem) {
                        if ($saleItem->billing_status === 'billed') {
                            throw new SaleItemAlreadyClaimedException(
                                "Item '{$saleItem->item_name_snapshot}' pada Bon [{$label}] sudah berstatus 'billed'."
                            );
                        }

                        if ($saleItem->billing_status !== 'unbilled') {
                            throw new StaleInvoiceCandidateException(
                                "Item '{$saleItem->item_name_snapshot}' pada Bon [{$label}] berstatus '{$saleItem->billing_status}' (wajib 'unbilled')."
                            );
                        }
                    }

                    $existingActiveClaims = InvoiceItem::query()
                        ->whereIn('active_sale_item_id', $actualSaleItemIds)
                        ->exists();

                    if ($existingActiveClaims) {
                        throw new SaleItemAlreadyClaimedException(
                            "Bon [{$label}] sudah diklaim aktif oleh invoice lain yang telah diterbitkan."
                        );
                    }
                }

                // 5. Hitung ulang total header menggunakan BCMath (mempertahankan NULL pada total_cooperative_amount)
                $totals = $this->calculator->calculateHeaderTotals($invoiceItems);

                // 6. Validasi nomor manual (3 digit 001-999) dan tentukan tahun dokumen dari invoice_date (TBD-07 DECIDED)
                $sequenceInput = $payload['sequence_number'] ?? null;
                $validatedSequenceCode = $this->documentNumberService->validateManualSequenceInput($sequenceInput);
                $documentYear = $this->documentNumberService->resolveDocumentYear($invoice->invoice_date);
                $issuedAt = now();

                $resolvedYear = $documentYear;
                $resolvedFormattedNumber = $this->documentNumberService->formatManualNumber($validatedSequenceCode);

                // 7. Reservasi nomor pada shared annual registry (unik tahunan lintas Nota & Surat Pengantar)
                $registry = $this->documentNumberService->claimManualNumber(
                    documentType: 'invoice',
                    documentYear: $documentYear,
                    sequenceInput: $validatedSequenceCode,
                    invoiceId: $invoice->id,
                    user: $user,
                    issuedAt: $issuedAt,
                    referenceLabel: "Nota Tagihan Invoice #{$invoice->id}",
                    sourceType: 'application_invoice'
                );

                // 8. Tetapkan nomor resmi dan tahun dokumen pada header invoice
                $invoice->invoice_number = $registry->formatted_number;
                $invoice->document_year = $registry->document_year;

                // 9. Klaim active_sale_item_id = sale_item_id pada seluruh item invoice
                //    (Dilindungi UNIQUE KEY uq_invoice_items_active_sale_item pada database)
                foreach ($invoiceItems as $invoiceItem) {
                    $invoiceItem->active_sale_item_id = $invoiceItem->sale_item_id;
                    $invoiceItem->save();
                }

                // 10. Ubah seluruh SaleItem sumber menjadi 'billed' dan proyeksikan header sales.billing_status
                foreach ($allLockedSaleItems as $saleItem) {
                    $saleItem->billing_status = 'billed';
                    $saleItem->save();
                }

                foreach ($saleIds as $saleId) {
                    /** @var Sale $sale */
                    $sale = $lockedSales->get($saleId);
                    $this->billingStatusProjector->project($sale, $lockedSaleItemsBySale->get($saleId));
                }

                // 11. Finalisasi header invoice menjadi issued
                $invoice->branch_name_snapshot = $branch->name;
                $invoice->branch_code_snapshot = $branch->code;
                $invoice->total_selling_amount = $totals['total_selling_amount'];
                $invoice->total_cooperative_amount = $totals['total_cooperative_amount'];
                $invoice->total_fee_amount = $totals['total_fee_amount'];
                $invoice->status = 'issued';
                $invoice->payment_status = 'unpaid';
                $invoice->issued_by = $user->id;
                $invoice->issued_at = $issuedAt;
                $invoice->save();

                return $invoice->fresh([
                    'branch',
                    'creator',
                    'issuer',
                    'items' => fn ($q) => $q->orderBy('id'),
                    'items.sale',
                    'items.saleItem',
                    'items.workUnit',
                ]);
            }, 3);
        } catch (QueryException $e) {
            if ($this->isActiveClaimUniqueConstraintViolation($e)) {
                throw new SaleItemAlreadyClaimedException(
                    'Konflik penerbitan bersamaan: satu atau lebih item Bon baru saja diklaim oleh invoice lain.',
                    0,
                    $e
                );
            }

            if ($this->isDocumentNumberUniqueConstraintViolation($e)) {
                $numLabel = $resolvedFormattedNumber ?: 'tersebut';
                $yearLabel = $resolvedYear ? " pada tahun {$resolvedYear}" : '';
                throw new DuplicateDocumentNumberException(
                    "Nomor {$numLabel} sudah digunakan{$yearLabel}. Silakan masukkan nomor lain.",
                    0,
                    $e
                );
            }

            throw $e;
        }
    }

    private function isActiveClaimUniqueConstraintViolation(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'uq_invoice_items_active_sale_item')
            || str_contains($message, 'invoice_items.active_sale_item_id');
    }

    private function isDocumentNumberUniqueConstraintViolation(QueryException $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'uq_doc_reg_year_seq')
            || str_contains($message, 'uq_doc_reg_year_formatted')
            || str_contains($message, 'uq_doc_reg_type_invoice')
            || str_contains($message, 'uq_invoices_year_number')
            || str_contains($message, 'document_number_registries.document_year')
            || str_contains($message, 'invoices.document_year');
    }
}

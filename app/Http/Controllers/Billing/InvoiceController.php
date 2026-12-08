<?php

namespace App\Http\Controllers\Billing;

use App\Http\Requests\Billing\StoreInvoiceDraftRequest;
use App\Http\Requests\Billing\UpdateInvoiceDraftRequest;
use App\Models\Branch;
use App\Models\Invoice;
use App\Services\DocumentNumberService;
use App\Services\InvoiceCandidateQueryService;
use App\Services\InvoiceDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller pengelolaan daftar invoice, detail, pratinjau HTML, dan lifecycle draft invoice.
 *
 * Seluruh mutasi draft (buat, ubah metadata, hapus) didelegasikan ke InvoiceDraftService.
 */
class InvoiceController extends BaseBillingController
{
    public function __construct(
        protected InvoiceDraftService $draftService,
        protected InvoiceCandidateQueryService $candidateQueryService,
        protected DocumentNumberService $documentNumberService
    ) {}

    /**
     * Menampilkan daftar invoice dengan filter cabang, periode, status, dan pencarian (HTML atau JSON).
     */
    public function index(Request $request): View|JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q'              => ['nullable', 'string', 'max:100'],
            'invoice_number' => ['nullable', 'string', 'max:100'],
            'status'         => ['nullable', Rule::in(['draft', 'issued', 'cancelled'])],
            'branch_id'      => ['nullable', 'integer', 'min:1'],
            'date_from'      => ['nullable', 'date_format:Y-m-d'],
            'date_to'        => ['nullable', 'date_format:Y-m-d'],
            'per_page'       => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'status.in'             => 'Filter status invoice tidak valid.',
            'branch_id.integer'     => 'Filter cabang harus berupa ID numerik yang valid.',
            'branch_id.min'         => 'Filter cabang tidak valid.',
            'date_from.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'date_to.date_format'   => 'Format tanggal akhir harus YYYY-MM-DD.',
            'per_page.integer'      => 'Jumlah item per halaman harus berupa angka bulat.',
            'per_page.min'          => 'Jumlah item per halaman minimal 1.',
            'per_page.max'          => 'Jumlah item per halaman maksimal 100.',
        ]);

        if ($validator->fails() && $request->expectsJson()) {
            return response()->json([
                'message'    => $validator->errors()->first(),
                'error_type' => 'validation_error',
                'errors'     => $validator->errors()->toArray(),
            ], 422);
        }

        $failedKeys = $validator->errors()->keys();
        $validInput = $validator->valid();
        $filters = [
            'q'              => !in_array('q', $failedKeys, true) ? trim((string) ($validInput['q'] ?? '')) : '',
            'invoice_number' => !in_array('invoice_number', $failedKeys, true) ? trim((string) ($validInput['invoice_number'] ?? '')) : '',
            'status'         => !in_array('status', $failedKeys, true) ? (string) ($validInput['status'] ?? '') : '',
            'branch_id'      => !in_array('branch_id', $failedKeys, true) && isset($validInput['branch_id']) && $validInput['branch_id'] !== ''
                ? (int) $validInput['branch_id']
                : null,
            'date_from'      => !in_array('date_from', $failedKeys, true) ? (string) ($validInput['date_from'] ?? '') : '',
            'date_to'        => !in_array('date_to', $failedKeys, true) ? (string) ($validInput['date_to'] ?? '') : '',
        ];
        $perPage = !in_array('per_page', $failedKeys, true) && isset($validInput['per_page']) && $validInput['per_page'] !== ''
            ? (int) $validInput['per_page']
            : 25;

        $query = Invoice::query()
            ->with(['branch:id,code,name,is_active', 'creator:id,name', 'issuer:id,name'])
            ->withCount('items');

        if ($filters['q'] !== '') {
            $term = addcslashes($filters['q'], '\\%_');
            $query->where(function ($sub) use ($term): void {
                $sub->where('invoices.invoice_number', 'like', "%{$term}%")
                    ->orWhere('invoices.subject', 'like', "%{$term}%")
                    ->orWhere('invoices.branch_name_snapshot', 'like', "%{$term}%");
            });
        }

        if ($filters['invoice_number'] !== '') {
            $term = addcslashes($filters['invoice_number'], '\\%_');
            $query->where('invoices.invoice_number', 'like', "%{$term}%");
        }

        if ($filters['status'] !== '') {
            $query->where('invoices.status', $filters['status']);
        }

        if ($filters['branch_id'] !== null) {
            $query->where('invoices.branch_id', $filters['branch_id']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('invoices.invoice_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('invoices.invoice_date', '<=', $filters['date_to']);
        }

        // Agregasi status kompatibel penuh dengan MySQL ONLY_FULL_GROUP_BY
        $statusCounts = (clone $query)
            ->reorder()
            ->select('invoices.status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('invoices.status')
            ->pluck('aggregate', 'status');

        $summary = [
            'total'     => (int) $statusCounts->sum(),
            'draft'     => (int) $statusCounts->get('draft', 0),
            'issued'    => (int) $statusCounts->get('issued', 0),
            'cancelled' => (int) $statusCounts->get('cancelled', 0),
        ];

        $invoices = $query
            ->orderByDesc('invoices.invoice_date')
            ->orderByDesc('invoices.id')
            ->paginate($perPage)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json([
                'data'    => $invoices->items(),
                'meta'    => [
                    'current_page' => $invoices->currentPage(),
                    'last_page'    => $invoices->lastPage(),
                    'per_page'     => $invoices->perPage(),
                    'total'        => $invoices->total(),
                ],
                'summary' => $summary,
                'filters' => $filters,
            ], 200);
        }

        $branches = Branch::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active']);

        // Preload ringkasan Bon & unit kerja untuk tampilan HTML tanpa memengaruhi kontrak JSON
        $invoices->getCollection()->loadMissing([
            'items:id,invoice_id,sale_id,sale_number_snapshot,work_unit_name_snapshot',
        ]);

        return view('billing.invoices.index', [
            'invoices'     => $invoices,
            'summary'      => $summary,
            'filters'      => $filters,
            'branches'     => $branches,
            'filterErrors' => $validator->errors(),
        ]);
    }

    /**
     * Menampilkan formulir pembuatan draft invoice baru.
     */
    public function create(Request $request): View
    {
        $branches = Branch::active()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $rawBranchId = old('branch_id', $request->query('branch_id'));
        $selectedBranchId = (is_numeric($rawBranchId) && (int) $rawBranchId > 0) ? (int) $rawBranchId : null;

        $preselectedSaleIds = collect((array) old('sale_ids', $request->query('sale_ids', [])))
            ->filter(fn ($id) => is_numeric($id) && (int) $id > 0)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $candidates = collect();
        if ($selectedBranchId !== null) {
            $candidates = collect(
                $this->candidateQueryService->paginate(['branch_id' => $selectedBranchId], 100)->items()
            );
        }

        return view('billing.invoices.create', [
            'branches'           => $branches,
            'selectedBranchId'   => $selectedBranchId,
            'preselectedSaleIds' => $preselectedSaleIds,
            'candidates'         => $candidates,
            'defaultInvoiceDate' => now('Asia/Jakarta')->toDateString(),
        ]);
    }

    /**
     * Menampilkan detail satu invoice beserta rincian item dan aksi penerbitan draft (HTML atau JSON).
     */
    public function show(Request $request, int $invoice): View|JsonResponse
    {
        $record = Invoice::query()->with([
            'branch',
            'creator',
            'issuer',
            'canceller',
            'items' => fn ($q) => $q->orderBy('id'),
            'items.sale',
            'items.saleItem',
            'items.workUnit',
        ])->find($invoice);

        if (!$record) {
            return $this->notFoundResponse($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => $record,
            ], 200);
        }

        $groupedBons = $record->items->groupBy('sale_id');
        $documentYear = $record->document_year
            ?? ($record->invoice_date ? (int) $record->invoice_date->format('Y') : null);
        $usedNumbersThisYear = $documentYear !== null
            ? $this->documentNumberService->getUsedNumbersSummaryForYear($documentYear)
            : [];

        return view('billing.invoices.show', [
            'invoice'             => $record,
            'groupedBons'         => $groupedBons,
            'documentYear'        => $documentYear,
            'officialPrefix'      => DocumentNumberService::OFFICIAL_PREFIX,
            'usedNumbersThisYear' => $usedNumbersThisYear,
        ]);
    }

    /**
     * Menampilkan pratinjau HTML internal nota tagihan per unit kerja.
     */
    public function preview(Request $request, int $invoice): View|JsonResponse
    {
        $record = Invoice::query()->with([
            'branch',
            'creator',
            'issuer',
            'items' => fn ($q) => $q->orderBy('work_unit_id')->orderBy('sale_id')->orderBy('id'),
            'items.sale',
            'items.workUnit',
        ])->find($invoice);

        if (!$record) {
            return $this->notFoundResponse($request);
        }

        $groupedByUnit = $record->items->groupBy(function ($item): string {
            return (string) ($item->workUnit?->name ?? $item->work_unit_name_snapshot ?? 'Unit Kerja Umum');
        });

        return view('billing.invoices.preview', [
            'invoice'       => $record,
            'groupedByUnit' => $groupedByUnit,
        ]);
    }

    /**
     * Menampilkan formulir edit draft invoice dan pengelolaan Bon utuh (khusus status draft).
     */
    public function edit(Request $request, int $invoice): View|RedirectResponse|JsonResponse
    {
        $record = Invoice::query()->with([
            'branch',
            'items' => fn ($q) => $q->orderBy('sale_id')->orderBy('id'),
            'items.sale',
            'items.workUnit',
        ])->find($invoice);

        if (!$record) {
            return $this->notFoundResponse($request);
        }

        if ($record->status !== 'draft') {
            $label = $record->invoice_number ?: "Invoice #{$record->id}";
            $message = "{$label} berstatus '" . strtoupper($record->status) . "' sehingga tidak dapat diedit.";

            if ($request->expectsJson()) {
                return $this->conflictResponse($request, $message, 'state_conflict');
            }

            return redirect()->route('billing.invoices.show', $record->id)
                ->with('error', $message);
        }

        $branches = Branch::active()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $attachedBons = $record->items->groupBy('sale_id');
        $attachedSaleIds = $attachedBons->keys()->map(fn ($id) => (int) $id)->all();

        $availableCandidates = collect(
            $this->candidateQueryService->paginate(['branch_id' => $record->branch_id], 100)->items()
        )->reject(fn ($sale) => in_array((int) $sale->id, $attachedSaleIds, true))->values();

        return view('billing.invoices.edit', [
            'invoice'             => $record,
            'branches'            => $branches,
            'attachedBons'        => $attachedBons,
            'availableCandidates' => $availableCandidates,
        ]);
    }

    /**
     * Membuat draft invoice baru via InvoiceDraftService.
     */
    public function store(StoreInvoiceDraftRequest $request): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request) {
            $invoice = $this->draftService->createDraft(
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = 'Draft invoice berhasil dibuat.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $invoice,
                ], 201);
            }

            return $this->redirectToInvoice($invoice->id, $message);
        });
    }

    /**
     * Memperbarui metadata header draft invoice via InvoiceDraftService.
     */
    public function update(UpdateInvoiceDraftRequest $request, int $invoice): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $invoice) {
            $updated = $this->draftService->updateDraft(
                $invoice,
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = 'Draft invoice berhasil diperbarui.';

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
     * Menghapus draft invoice secara permanen tanpa mengubah Bon sumber.
     */
    public function destroy(Request $request, int $invoice): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $invoice) {
            $this->draftService->deleteDraft(
                $invoice,
                $this->authenticatedUser()
            );

            $message = 'Draft invoice berhasil dihapus.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 200);
            }

            return $this->redirectToInvoicesIndex($message);
        });
    }
}

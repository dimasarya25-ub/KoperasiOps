<?php

namespace App\Http\Controllers\Sales;

use App\Http\Requests\Sales\StoreSaleDraftRequest;
use App\Http\Requests\Sales\UpdateSaleDraftRequest;
use App\Models\Branch;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleDraftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Controller pengelolaan header transaksi Bon berstatus draft, daftar Bon, dan detail Bon.
 *
 * Seluruh operasi pembuatan, pembaruan, dan penghapusan draft didelegasikan
 * sepenuhnya ke SaleDraftService.
 */
class SaleController extends BaseSalesController
{
    public function __construct(
        protected SaleDraftService $draftService
    ) {}

    /**
     * Menampilkan daftar transaksi Bon Unit Kerja BNI (HTML Blade atau JSON read-only).
     */
    public function index(Request $request): View|JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'q'           => ['nullable', 'string', 'max:100'],
            'sale_number' => ['nullable', 'string', 'max:100'],
            'pic_name'    => ['nullable', 'string', 'max:100'],
            'status'      => ['nullable', Rule::in(['draft', 'posted', 'cancelled'])],
            'branch_id'   => ['nullable', 'integer', 'min:1'],
            'date_from'   => ['nullable', 'date_format:Y-m-d'],
            'date_to'     => ['nullable', 'date_format:Y-m-d'],
        ], [
            'status.in'             => 'Filter status Bon tidak valid.',
            'branch_id.integer'     => 'Filter cabang harus berupa ID numerik yang valid.',
            'branch_id.min'         => 'Filter cabang tidak valid.',
            'date_from.date_format' => 'Format tanggal awal harus YYYY-MM-DD.',
            'date_to.date_format'   => 'Format tanggal akhir harus YYYY-MM-DD.',
        ]);

        if ($validator->fails() && $request->expectsJson()) {
            return response()->json([
                'message'    => $validator->errors()->first(),
                'error_type' => 'validation_error',
                'errors'     => $validator->errors()->toArray(),
            ], 422);
        }

        // Ambil hanya parameter query yang lolos validasi agar input tidak valid tidak masuk ke query DB
        $failedKeys = $validator->errors()->keys();
        $validated = $validator->valid();
        $filters = [
            'q'           => !in_array('q', $failedKeys, true) ? trim((string) ($validated['q'] ?? '')) : '',
            'sale_number' => !in_array('sale_number', $failedKeys, true) ? trim((string) ($validated['sale_number'] ?? '')) : '',
            'pic_name'    => !in_array('pic_name', $failedKeys, true) ? trim((string) ($validated['pic_name'] ?? '')) : '',
            'status'      => !in_array('status', $failedKeys, true) ? (string) ($validated['status'] ?? '') : '',
            'branch_id'   => !in_array('branch_id', $failedKeys, true) && isset($validated['branch_id']) && $validated['branch_id'] !== ''
                ? (int) $validated['branch_id']
                : null,
            'date_from'   => !in_array('date_from', $failedKeys, true) ? (string) ($validated['date_from'] ?? '') : '',
            'date_to'     => !in_array('date_to', $failedKeys, true) ? (string) ($validated['date_to'] ?? '') : '',
        ];

        $query = Sale::bon()
            ->with(['branch', 'workUnit', 'creator'])
            ->withCount('items');

        if ($filters['q'] !== '') {
            $term = addcslashes($filters['q'], '\\%_');
            $query->where(function ($sub) use ($term): void {
                $sub->where('sale_number', 'like', "%{$term}%")
                    ->orWhere('physical_bon_number', 'like', "%{$term}%")
                    ->orWhere('pic_name', 'like', "%{$term}%");
            });
        }

        if ($filters['sale_number'] !== '') {
            $term = addcslashes($filters['sale_number'], '\\%_');
            $query->where(function ($sub) use ($term): void {
                $sub->where('sale_number', 'like', "%{$term}%")
                    ->orWhere('physical_bon_number', 'like', "%{$term}%");
            });
        }

        if ($filters['pic_name'] !== '') {
            $term = addcslashes($filters['pic_name'], '\\%_');
            $query->where('pic_name', 'like', "%{$term}%");
        }

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['branch_id'] !== null) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if ($filters['date_from'] !== '') {
            $query->whereDate('transaction_date', '>=', $filters['date_from']);
        }

        if ($filters['date_to'] !== '') {
            $query->whereDate('transaction_date', '<=', $filters['date_to']);
        }

        // Hitung ringkasan faktual jumlah transaksi per status sesuai filter aktif
        // Hapus kolom warisan (sales.* & items_count subquery) dan order agar kompatibel dengan MySQL ONLY_FULL_GROUP_BY
        $statusCounts = (clone $query)
            ->reorder()
            ->select('sales.status')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('sales.status')
            ->pluck('aggregate', 'status');

        $summary = [
            'total'     => (int) $statusCounts->sum(),
            'draft'     => (int) $statusCounts->get('draft', 0),
            'posted'    => (int) $statusCounts->get('posted', 0),
            'cancelled' => (int) $statusCounts->get('cancelled', 0),
        ];

        $sales = $query
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($sales, 200);
        }

        $branches = Branch::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active']);

        return view('sales.index', [
            'sales'        => $sales,
            'branches'     => $branches,
            'summary'      => $summary,
            'filters'      => $filters,
            'filterErrors' => $validator->errors(),
        ]);
    }

    /**
     * Menampilkan detail transaksi Bon (JSON untuk Fetch API, atau Blade view).
     */
    public function show(Request $request, int $sale): View|JsonResponse
    {
        $record = Sale::bon()->with([
            'items' => fn ($query) => $query->orderBy('id'),
            'items.product',
            'items.unit',
            'items.stockMutation',
            'branch',
            'workUnit',
            'creator',
            'poster',
            'canceller',
        ])->find($sale);

        if (!$record) {
            return $this->notFoundResponse($request);
        }

        if ($request->expectsJson() || !view()->exists('sales.show')) {
            return response()->json([
                'data' => $record,
            ], 200);
        }

        return view('sales.show', ['sale' => $record]);
    }

    /**
     * Menampilkan formulir pembuatan draft Bon baru (read-only).
     */
    public function create(Request $request): View
    {
        $branches = Branch::active()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $products = Product::active()
            ->with('unit:id,name,symbol')
            ->orderBy('name')
            ->get(['id', 'unit_id', 'code', 'name', 'type']);

        $initialWorkUnits = collect();
        $oldBranchId = old('branch_id');
        if (is_numeric($oldBranchId) && (int) $oldBranchId > 0) {
            $selectedBranch = Branch::active()->find((int) $oldBranchId);
            if ($selectedBranch) {
                $initialWorkUnits = $selectedBranch->workUnits()
                    ->active()
                    ->orderBy('name')
                    ->get(['id', 'name']);
            }
        }

        return view('sales.create', [
            'branches'         => $branches,
            'products'         => $products,
            'initialWorkUnits' => $initialWorkUnits,
        ]);
    }

    /**
     * Menampilkan formulir pengeditan draft Bon serta manajemen item dinamis (khusus status draft).
     */
    public function edit(Request $request, int $sale): View|RedirectResponse|JsonResponse
    {
        $record = Sale::bon()->with([
            'items' => fn ($query) => $query->orderBy('id'),
            'items.product.unit',
            'items.unit',
            'branch',
            'workUnit',
        ])->find($sale);

        if (!$record) {
            return $this->notFoundResponse($request);
        }

        if ($record->status !== 'draft') {
            $label = $record->sale_number ?: "Bon #{$record->id}";
            $message = "{$label} berstatus '" . strtoupper($record->status) . "' sehingga form edit tidak tersedia.";

            if ($request->expectsJson()) {
                return $this->conflictResponse($request, $message);
            }

            return redirect()->route('sales.show', $record->id)
                ->with('error', $message);
        }

        $branches = Branch::active()
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        $products = Product::active()
            ->with('unit:id,name,symbol')
            ->orderBy('name')
            ->get(['id', 'unit_id', 'code', 'name', 'type']);

        $initialWorkUnits = collect();
        $targetBranchId = old('branch_id', $record->branch_id);
        if (is_numeric($targetBranchId) && (int) $targetBranchId > 0) {
            $selectedBranch = Branch::active()->find((int) $targetBranchId);
            if ($selectedBranch) {
                $initialWorkUnits = $selectedBranch->workUnits()
                    ->active()
                    ->orderBy('name')
                    ->get(['id', 'name']);
            }
        }

        return view('sales.edit', [
            'sale'             => $record,
            'branches'         => $branches,
            'products'         => $products,
            'initialWorkUnits' => $initialWorkUnits,
        ]);
    }

    /**
     * Membuat transaksi Bon baru berstatus draft via SaleDraftService.
     */
    public function store(StoreSaleDraftRequest $request): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request) {
            $sale = $this->draftService->createDraft(
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = 'Draft Bon berhasil dibuat.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $sale,
                ], 201);
            }

            return $this->redirectToSale($sale->id, $message);
        });
    }

    /**
     * Memperbarui data header draft Bon via SaleDraftService.
     */
    public function update(UpdateSaleDraftRequest $request, int $sale): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $sale) {
            $updated = $this->draftService->updateDraft(
                $sale,
                $request->servicePayload(),
                $this->authenticatedUser()
            );

            $message = 'Draft Bon berhasil diperbarui.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'data'    => $updated,
                ], 200);
            }

            return $this->redirectToSale($updated->id, $message);
        });
    }

    /**
     * Menghapus transaksi Bon yang masih berstatus draft beserta seluruh itemnya via SaleDraftService.
     */
    public function destroy(Request $request, int $sale): RedirectResponse|JsonResponse
    {
        return $this->executeDomainAction($request, function () use ($request, $sale) {
            $this->draftService->deleteDraft(
                $sale,
                $this->authenticatedUser()
            );

            $message = 'Draft Bon berhasil dihapus.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 200);
            }

            return $this->redirectToSalesIndex($message);
        });
    }
}

<?php

namespace App\Http\Controllers\Billing;

use App\Http\Requests\Billing\FilterInvoiceCandidatesRequest;
use App\Models\Branch;
use App\Services\InvoiceCandidateQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * Controller read-only untuk daftar kandidat Bon utuh yang layak ditagihkan (Phase 5).
 *
 * Seluruh query seleksi dan ringkasan didelegasikan ke InvoiceCandidateQueryService.
 */
class InvoiceCandidateController extends BaseBillingController
{
    public function __construct(
        protected InvoiceCandidateQueryService $candidateQueryService
    ) {}

    /**
     * Menampilkan daftar kandidat Bon utuh terpaginasi beserta ringkasan agregat (HTML atau JSON).
     */
    public function index(FilterInvoiceCandidatesRequest $request): View|JsonResponse
    {
        $filters = $request->filterPayload();
        $candidates = $this->candidateQueryService->paginate($filters, $request->perPage());
        $summary = $this->candidateQueryService->summarize($filters);

        if ($request->expectsJson()) {
            return response()->json([
                'data'    => $candidates->items(),
                'meta'    => [
                    'current_page' => $candidates->currentPage(),
                    'last_page'    => $candidates->lastPage(),
                    'per_page'     => $candidates->perPage(),
                    'total'        => $candidates->total(),
                ],
                'summary' => $summary,
                'filters' => $filters,
            ], 200);
        }

        $branches = Branch::query()
            ->orderBy('name')
            ->get(['id', 'name', 'code', 'is_active']);

        return view('billing.candidates.index', [
            'candidates' => $candidates,
            'summary'    => $summary,
            'filters'    => $filters,
            'perPage'    => $request->perPage(),
            'branches'   => $branches,
        ]);
    }
}

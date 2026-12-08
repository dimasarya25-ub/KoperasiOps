<?php

namespace App\Services;

use App\Models\Sale;
use App\Services\Concerns\ParsesStrictSaleDates;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;

/**
 * Query service read-only untuk kandidat tagihan Billing Phase 5 (level Bon utuh).
 *
 * Menegakkan aturan Whole-Bon Billing:
 * - Hanya Bon (transaction_type = 'bon')
 * - Status transaksi 'posted' dan sales.billing_status = 'unbilled'
 * - Memiliki minimal 1 SaleItem dan seluruh SaleItem berstatus 'unbilled'
 * - Tidak memiliki klaim aktif (invoice_items.active_sale_item_id IS NOT NULL)
 * - Kompatibel penuh dengan MySQL ONLY_FULL_GROUP_BY
 */
class InvoiceCandidateQueryService
{
    use ParsesStrictSaleDates;

    public function __construct(
        protected InvoiceFinancialCalculator $calculator
    ) {}

    /**
     * Membangun query dasar kandidat Bon utuh sesuai filter cabang, periode, unit, dan pencarian.
     *
     * @param  array<string, mixed>  $filters
     */
    public function baseQuery(array $filters = []): Builder
    {
        $query = Sale::query()
            ->where('sales.transaction_type', 'bon')
            ->where('sales.status', 'posted')
            ->where('sales.billing_status', 'unbilled')
            ->whereHas('items')
            ->whereDoesntHave('items', function (Builder $sub): void {
                $sub->whereNull('billing_status')
                    ->orWhere('billing_status', '!=', 'unbilled');
            })
            ->whereDoesntHave('invoiceItems', function (Builder $sub): void {
                $sub->whereNotNull('active_sale_item_id');
            })
            ->whereDoesntHave('items', function (Builder $sub): void {
                $sub->whereHas('activeInvoiceItem');
            });

        $branchId = $this->parseOptionalPositiveInt($filters['branch_id'] ?? null, 'branch_id');
        if ($branchId !== null) {
            $query->where('sales.branch_id', $branchId);
        }

        $workUnitId = $this->parseOptionalPositiveInt($filters['work_unit_id'] ?? null, 'work_unit_id');
        if ($workUnitId !== null) {
            $query->where('sales.work_unit_id', $workUnitId);
        }

        $dateFrom = $this->parseOptionalDateFilter($filters['date_from'] ?? null, 'date_from');
        if ($dateFrom !== null) {
            $query->whereDate('sales.transaction_date', '>=', $dateFrom);
        }

        $dateTo = $this->parseOptionalDateFilter($filters['date_to'] ?? null, 'date_to');
        if ($dateTo !== null) {
            $query->whereDate('sales.transaction_date', '<=', $dateTo);
        }

        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            throw new InvalidArgumentException('Tanggal awal (date_from) tidak boleh lebih besar dari tanggal akhir (date_to).');
        }

        $search = $this->normalizeOptionalString($filters['q'] ?? null);
        if ($search !== null) {
            $term = addcslashes($search, '\\%_');
            $query->where(function (Builder $sub) use ($term): void {
                $sub->where('sales.sale_number', 'like', "%{$term}%")
                    ->orWhere('sales.physical_bon_number', 'like', "%{$term}%")
                    ->orWhere('sales.pic_name', 'like', "%{$term}%");
            });
        }

        $saleNumber = $this->normalizeOptionalString($filters['sale_number'] ?? null);
        if ($saleNumber !== null) {
            $term = addcslashes($saleNumber, '\\%_');
            $query->where(function (Builder $sub) use ($term): void {
                $sub->where('sales.sale_number', 'like', "%{$term}%")
                    ->orWhere('sales.physical_bon_number', 'like', "%{$term}%");
            });
        }

        $picName = $this->normalizeOptionalString($filters['pic_name'] ?? null);
        if ($picName !== null) {
            $term = addcslashes($picName, '\\%_');
            $query->where('sales.pic_name', 'like', "%{$term}%");
        }

        return $query;
    }

    /**
     * Mengambil daftar kandidat Bon utuh terpaginasi dengan eager loading relasi secukupnya.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        if ($perPage < 1 || $perPage > 100) {
            throw new InvalidArgumentException('Nilai perPage harus berada di antara 1 sampai 100.');
        }

        return $this->baseQuery($filters)
            ->with([
                'branch:id,code,name,is_active',
                'workUnit:id,branch_id,code,name,pic_name,is_active',
                'items' => fn ($q) => $q->orderBy('id'),
            ])
            ->withCount('items')
            ->orderByDesc('sales.transaction_date')
            ->orderByDesc('sales.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menghitung ringkasan kandidat tagihan secara aman terhadap MySQL ONLY_FULL_GROUP_BY
     * serta presisi BCMath skala 2 tanpa mengubah nilai NULL menjadi nol.
     *
     * @param  array<string, mixed>  $filters
     * @return array{
     *     total_bons: int,
     *     total_selling_amount: string,
     *     total_cooperative_amount: ?string,
     *     total_fee_amount: string,
     *     counts_by_branch: array<int, int>
     * }
     */
    public function summarize(array $filters = []): array
    {
        $base = $this->baseQuery($filters);

        // Query agregasi bersih tanpa kolom non-agregat warisan agar aman pada MySQL ONLY_FULL_GROUP_BY
        $totalBons = (int) (clone $base)
            ->reorder()
            ->selectRaw('COUNT(*) as aggregate')
            ->value('aggregate');

        $countsByBranch = (clone $base)
            ->reorder()
            ->select('sales.branch_id')
            ->selectRaw('COUNT(*) as aggregate')
            ->groupBy('sales.branch_id')
            ->pluck('aggregate', 'branch_id')
            ->mapWithKeys(fn ($count, $branchId) => [(int) $branchId => (int) $count])
            ->all();

        $rows = (clone $base)
            ->reorder()
            ->get([
                'sales.id',
                'sales.total_selling_amount',
                'sales.total_cooperative_amount',
                'sales.total_fee_amount',
            ]);

        $totalSelling = '0.00';
        $totalCooperative = null;
        $totalFee = '0.00';

        foreach ($rows as $row) {
            $totalSelling = bcadd($totalSelling, (string) $row->total_selling_amount, InvoiceFinancialCalculator::SCALE);
            if ($row->total_cooperative_amount !== null) {
                $totalCooperative = bcadd(
                    $totalCooperative ?? '0.00',
                    (string) $row->total_cooperative_amount,
                    InvoiceFinancialCalculator::SCALE
                );
            }
            $totalFee = bcadd($totalFee, (string) $row->total_fee_amount, InvoiceFinancialCalculator::SCALE);
        }

        return [
            'total_bons'               => $totalBons,
            'total_selling_amount'     => $totalSelling,
            'total_cooperative_amount' => $totalCooperative,
            'total_fee_amount'         => $totalFee,
            'counts_by_branch'         => $countsByBranch,
        ];
    }

    private function parseOptionalPositiveInt(mixed $value, string $fieldName): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value)) {
            if ($value < 1) {
                throw new InvalidArgumentException("Filter {$fieldName} harus berupa bilangan bulat positif.");
            }

            return $value;
        }

        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }

        throw new InvalidArgumentException("Filter {$fieldName} harus berupa ID numerik yang valid.");
    }

    private function parseOptionalDateFilter(mixed $value, string $fieldName): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        return $this->parseStrictDate($value, $fieldName)->toDateString();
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


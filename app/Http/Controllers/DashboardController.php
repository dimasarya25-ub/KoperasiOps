<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\WorkUnit;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const INDONESIAN_MONTHS = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Menampilkan Dashboard Operasional KoperasiOps secara read-only.
     */
    public function __invoke(): View
    {
        $now = now(config('app.timezone', 'Asia/Jakarta'));
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $monthEnd = $now->copy()->endOfMonth()->toDateString();
        $periodLabel = (self::INDONESIAN_MONTHS[$now->month] ?? $now->format('F')) . ' ' . $now->year;

        $postedBonThisMonthQuery = Sale::bon()
            ->posted()
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $monthEnd);

        $bonThisMonthCount = (clone $postedBonThisMonthQuery)->count();
        $rawSalesSum = (clone $postedBonThisMonthQuery)->sum('total_selling_amount');
        $salesThisMonthAmount = $this->normalizeDecimalAmount($rawSalesSum);

        $bonDraftThisMonthCount = Sale::bon()
            ->draft()
            ->whereDate('transaction_date', '>=', $monthStart)
            ->whereDate('transaction_date', '<=', $monthEnd)
            ->count();

        $recentBons = Sale::bon()
            ->with(['branch:id,name,code', 'workUnit:id,name,code'])
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        $stats = [
            'products_count'            => Product::count(),
            'categories_count'          => Category::count(),
            'units_count'               => Unit::count(),
            'branches_count'            => Branch::count(),
            'work_units_count'          => WorkUnit::count(),
            'suppliers_count'           => Supplier::count(),
            'bon_this_month_count'      => $bonThisMonthCount,
            'bon_draft_this_month_count' => $bonDraftThisMonthCount,
            'sales_this_month_amount'   => $salesThisMonthAmount,
            'month_start'               => $monthStart,
            'month_end'                 => $monthEnd,
            'period_label'              => $periodLabel,
        ];

        return view('dashboard', compact('stats', 'recentBons'));
    }

    private function normalizeDecimalAmount(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        $raw = trim((string) $value);
        if (preg_match('/^(-?\d+)(?:\.(\d+))?$/', $raw, $matches)) {
            $intPart = $matches[1];
            $decPart = substr(str_pad($matches[2] ?? '00', 2, '0', STR_PAD_RIGHT), 0, 2);
            return $intPart . '.' . $decPart;
        }

        return number_format((float) $value, 2, '.', '');
    }
}

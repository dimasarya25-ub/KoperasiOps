<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class StockOverviewController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Menampilkan ringkasan saldo seluruh produk fisik (goods).
     */
    public function index(Request $request): View
    {
        $query = Product::goods()
            ->with(['category', 'unit'])
            ->active();

        // Pencarian nama atau kode produk
        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        // Filter Kategori
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        // Ambil produk dan hitung saldo stok dinamis via StockService
        $allProducts = $query->orderBy('name')->get();

        $processed = $allProducts->map(function ($product) {
            $currentStock = $this->stockService->getCurrentStock($product->id);
            $minStock = (int) ($product->min_stock ?? 0);

            if ($currentStock <= 0) {
                $status = 'habis';
            } elseif ($currentStock <= $minStock) {
                $status = 'menipis';
            } else {
                $status = 'aman';
            }

            $product->current_stock = $currentStock;
            $product->stock_status = $status;

            return $product;
        });

        // Statistik ringkasan persediaan sebelum filter status
        $stats = [
            'total'   => $processed->count(),
            'aman'    => $processed->where('stock_status', 'aman')->count(),
            'menipis' => $processed->where('stock_status', 'menipis')->count(),
            'habis'   => $processed->where('stock_status', 'habis')->count(),
            'negatif' => $processed->filter(fn($p) => $p->current_stock < 0)->count(),
        ];

        // Filter Status Stok (aman, menipis, habis)
        if ($request->filled('status')) {
            $statusFilter = $request->input('status');
            $processed = $processed->filter(function ($item) use ($statusFilter) {
                return $item->stock_status === $statusFilter;
            });
        }

        // Pagination Collection
        $page = (int) $request->input('page', 1);
        $perPage = 15;
        $items = $processed->forPage($page, $perPage)->values();
        $products = new LengthAwarePaginator(
            $items,
            $processed->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $categories = Category::active()->orderBy('name')->get();

        return view('inventory.overview', compact('products', 'categories', 'stats'));
    }
}


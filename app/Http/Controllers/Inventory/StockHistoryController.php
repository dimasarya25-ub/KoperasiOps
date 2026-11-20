<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMutation;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockHistoryController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Menampilkan daftar seluruh riwayat mutasi persediaan.
     */
    public function index(Request $request): View
    {
        $query = StockMutation::with(['product.unit', 'supplier', 'creator', 'poster', 'reversalOf', 'reversal']);

        // Filter Produk
        if ($request->filled('product_id')) {
            $query->where('product_id', $request->input('product_id'));
        }

        // Filter Tipe Mutasi
        if ($request->filled('mutation_type')) {
            $query->where('mutation_type', $request->input('mutation_type'));
        }

        // Filter Status Transaksi (posted, reversed, draft)
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter Rentang Tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('transaction_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transaction_at', '<=', $request->input('date_to'));
        }

        $mutations = $query->orderBy('transaction_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(15)
            ->withQueryString();

        $products = Product::goods()->active()->orderBy('name')->get();

        return view('inventory.history.index', compact('mutations', 'products'));
    }

    /**
     * Menampilkan detail lengkap suatu mutasi persediaan beserta audit trail-nya.
     */
    public function show(StockMutation $stockMutation): View
    {
        $stockMutation->load([
            'product.unit',
            'product.category',
            'supplier',
            'creator',
            'poster',
            'reversalOf',
            'reversal',
        ]);

        return view('inventory.history.show', compact('stockMutation'));
    }

    /**
     * Menampilkan kartu stok kronologis untuk suatu produk tertentu.
     */
    public function card(Product $product): View
    {
        $product->load(['unit', 'category']);

        $runningHistory = $this->stockService->calculateRunningBalance($product->id);
        $currentStock   = $this->stockService->getCurrentStock($product->id);

        return view('inventory.history.card', compact('product', 'runningHistory', 'currentStock'));
    }
}


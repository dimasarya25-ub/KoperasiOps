<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\StockInsufficientException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockAdjustmentRequest;
use App\Models\Product;
use App\Services\StockMutationService;
use App\Services\StockService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StockAdjustmentController extends Controller
{
    public function __construct(
        protected StockMutationService $mutationService,
        protected StockService $stockService
    ) {}

    /**
     * Menampilkan formulir penyesuaian stok fisik (opname) atau kalkulasi preview delta via JSON.
     */
    public function create(Request $request): View|JsonResponse
    {
        if ($request->wantsJson()) {
            $productId = $request->input('product_id');
            $opnameAt = $request->input('opname_at') ?: now();
            $physicalQty = (int) $request->input('physical_quantity', 0);

            $product = Product::goods()->active()->with('unit')->find($productId);
            if (!$product) {
                return response()->json(['error' => 'Produk tidak ditemukan atau bukan barang fisik aktif.'], 404);
            }

            $bookBalance = $this->stockService->getBookBalanceAt($product->id, $opnameAt);
            $delta = $physicalQty - $bookBalance;
            $direction = $delta > 0 ? 'in' : ($delta < 0 ? 'out' : 'none');

            return response()->json([
                'product_id'        => $product->id,
                'product_name'      => $product->name,
                'unit_name'         => $product->unit->name ?? 'Pcs',
                'book_balance'      => $bookBalance,
                'physical_quantity' => $physicalQty,
                'delta'             => $delta,
                'direction'         => $direction,
                'is_noop'           => $delta === 0,
            ]);
        }

        $products = Product::goods()->with('unit')->active()->orderBy('name')->get();

        $selectedProduct = null;
        $currentStock = null;

        if ($request->filled('product_id')) {
            $selectedProduct = Product::goods()->with('unit')->find($request->input('product_id'));
            if ($selectedProduct) {
                $currentStock = $this->stockService->getCurrentStock($selectedProduct->id);
            }
        }

        return view('inventory.adjustment.create', compact('products', 'selectedProduct', 'currentStock'));
    }

    /**
     * Menyimpan hasil penyesuaian stok fisik (opname).
     */
    public function store(StockAdjustmentRequest $request): RedirectResponse
    {
        try {
            $payload = [
                'product_id'        => $request->input('product_id'),
                'physical_quantity' => $request->input('physical_quantity'),
                'opname_at'         => $request->input('opname_at'),
                'reason'            => $request->input('reason'),
                'notes'             => $request->input('notes'),
            ];

            $result = $this->mutationService->postStockAdjustment($payload, Auth::user());

            if (!$result['adjusted']) {
                return redirect()->route('inventory.overview')
                    ->with('info', $result['message']);
            }

            $sign = $result['delta'] > 0 ? "+{$result['delta']}" : (string)$result['delta'];

            return redirect()->route('inventory.overview')
                ->with('success', "Penyesuaian stok opname berhasil disimpan (Koreksi: {$sign} {$result['mutation']->unit->name}).");

        } catch (StockInsufficientException|InvalidProductTypeException|InactiveProductException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan sistem saat memproses penyesuaian stok.');
        }
    }
}


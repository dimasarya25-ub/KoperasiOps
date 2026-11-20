<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\DuplicateProductInBatchException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\StockInsufficientException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\BatchPurchaseRequest;
use App\Http\Requests\Inventory\StockInRequest;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\StockMutationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StockInController extends Controller
{
    public function __construct(
        protected StockMutationService $mutationService
    ) {}

    /**
     * Menampilkan formulir penerimaan barang masuk (pembelian).
     */
    public function create(): View
    {
        $products = Product::goods()->with('unit')->active()->orderBy('name')->get();
        $suppliers = Supplier::active()->orderBy('name')->get();

        return view('inventory.in.create', compact('products', 'suppliers'));
    }

    /**
     * Menyimpan transaksi pembelian barang tunggal (Single Stock In).
     */
    public function store(StockInRequest $request): RedirectResponse
    {
        try {
            $payload = [
                'product_id'       => $request->input('product_id'),
                'supplier_id'      => $request->input('supplier_id'),
                'mutation_type'    => 'purchase',
                'direction'        => 'in',
                'quantity'         => $request->input('quantity'),
                'transaction_at'   => $request->input('transaction_at'),
                'reference_number' => $request->input('reference_number'),
                'reason'           => $request->input('reason'),
                'notes'            => $request->input('notes'),
            ];

            $mutation = $this->mutationService->postSingleMutation($payload, Auth::user());

            return redirect()->route('inventory.overview')
                ->with('success', "Barang masuk '{$mutation->product->name}' berhasil dicatat (+{$mutation->quantity} {$mutation->unit->name}).");

        } catch (InvalidProductTypeException|InactiveProductException|StockInsufficientException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan sistem saat memproses penerimaan barang.');
        }
    }

    /**
     * Menyimpan transaksi pembelian faktur multi-produk (Batch Purchase).
     */
    public function storeBatch(BatchPurchaseRequest $request): RedirectResponse
    {
        try {
            $payload = [
                'supplier_id'      => $request->input('supplier_id'),
                'reference_number' => $request->input('reference_number'),
                'transaction_at'   => $request->input('transaction_at'),
                'reason'           => $request->input('reason'),
                'notes'            => $request->input('notes'),
                'items'            => $request->input('items'),
            ];

            $result = $this->mutationService->postBatchPurchase($payload, Auth::user());

            return redirect()->route('inventory.overview')
                ->with('success', "Penerimaan faktur batch pembelian berhasil dicatat ({$result['count']} barang).");

        } catch (DuplicateProductInBatchException|InvalidProductTypeException|InactiveProductException|StockInsufficientException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan sistem saat memproses batch pembelian.');
        }
    }
}


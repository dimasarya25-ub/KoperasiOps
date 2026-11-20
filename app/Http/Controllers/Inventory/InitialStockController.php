<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\DuplicateInitialStockException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\StockInsufficientException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\InitialStockRequest;
use App\Models\Product;
use App\Services\StockMutationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class InitialStockController extends Controller
{
    public function __construct(
        protected StockMutationService $mutationService
    ) {}

    /**
     * Menampilkan formulir khusus pencatatan saldo awal produk.
     */
    public function create(): View
    {
        // Hanya tampilkan produk fisik aktif yang belum pernah memiliki initial_stock
        $products = Product::goods()
            ->with('unit')
            ->active()
            ->whereDoesntHave('stockMutations', function ($q) {
                $q->where('mutation_type', 'initial_stock')
                  ->whereIn('status', ['draft', 'posted', 'reversed']);
            })
            ->orderBy('name')
            ->get();

        return view('inventory.initial-stock.create', compact('products'));
    }

    /**
     * Menyimpan pencatatan saldo awal persediaan.
     */
    public function store(InitialStockRequest $request): RedirectResponse
    {
        try {
            $payload = [
                'product_id'     => $request->input('product_id'),
                'mutation_type'  => 'initial_stock',
                'direction'      => 'in',
                'quantity'       => $request->input('quantity'),
                'transaction_at' => $request->input('transaction_at'),
                'reason'         => $request->input('reason') ?: 'Inisialisasi saldo awal produk',
                'notes'          => $request->input('notes'),
            ];

            $mutation = $this->mutationService->postSingleMutation($payload, Auth::user());

            return redirect()->route('inventory.overview')
                ->with('success', "Saldo awal untuk produk '{$mutation->product->name}' berhasil dicatat ({$mutation->quantity} {$mutation->unit->name}).");

        } catch (DuplicateInitialStockException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (InvalidProductTypeException|InactiveProductException|StockInsufficientException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan sistem saat menyimpan saldo awal.');
        }
    }
}


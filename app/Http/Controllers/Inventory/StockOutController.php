<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidMutationDirectionException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\StockInsufficientException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockOutRequest;
use App\Models\Product;
use App\Services\StockMutationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class StockOutController extends Controller
{
    public function __construct(
        protected StockMutationService $mutationService
    ) {}

    /**
     * Menampilkan formulir pengeluaran barang non-penjualan (Internal Use / Donasi).
     */
    public function create(): View
    {
        $products = Product::goods()->with('unit')->active()->orderBy('name')->get();

        return view('inventory.out.create', compact('products'));
    }

    /**
     * Menyimpan mutasi pengeluaran persediaan.
     */
    public function store(StockOutRequest $request): RedirectResponse
    {
        try {
            $payload = [
                'product_id'       => $request->input('product_id'),
                'mutation_type'    => $request->input('mutation_type'),
                'direction'        => 'out',
                'quantity'         => $request->input('quantity'),
                'transaction_at'   => $request->input('transaction_at'),
                'reference_number' => null,
                'reason'           => $request->input('reason'),
                'notes'            => $request->input('notes'),
            ];

            $mutation = $this->mutationService->postSingleMutation($payload, Auth::user());

            return redirect()->route('inventory.overview')
                ->with('success', "Pengeluaran barang '{$mutation->product->name}' berhasil dicatat (-{$mutation->quantity} {$mutation->unit->name}).");

        } catch (StockInsufficientException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (InvalidProductTypeException|InactiveProductException|InvalidMutationDirectionException $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Terjadi kesalahan sistem saat memproses pengeluaran barang.');
        }
    }
}


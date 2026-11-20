<?php

namespace App\Http\Controllers\Inventory;

use App\Exceptions\AlreadyReversedException;
use App\Exceptions\CannotReverseReversalException;
use App\Exceptions\InvalidMutationStateException;
use App\Exceptions\StockInsufficientException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockReversalRequest;
use App\Models\StockMutation;
use App\Services\StockMutationService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class StockReversalController extends Controller
{
    public function __construct(
        protected StockMutationService $mutationService
    ) {}

    /**
     * Membalik transaksi persediaan yang sudah berstatus posted.
     */
    public function store(StockReversalRequest $request, StockMutation $stockMutation): RedirectResponse
    {
        try {
            $contra = $this->mutationService->reverseTransaction(
                $stockMutation->id,
                $request->input('reason'),
                Auth::user()
            );

            return redirect()->back()
                ->with('success', "Transaksi #{$stockMutation->id} berhasil dibalik melalui contra-entry #{$contra->id}.");

        } catch (AlreadyReversedException|CannotReverseReversalException|InvalidMutationStateException|StockInsufficientException $e) {
            return redirect()->back()
                ->with('error', $e->getMessage());
        } catch (Exception $e) {
            return redirect()->back()
                ->with('error', 'Terjadi kesalahan sistem saat membalik transaksi.');
        }
    }
}


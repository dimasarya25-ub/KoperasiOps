<?php

namespace App\Http\Controllers\Sales;

use App\Exceptions\AlreadyReversedException;
use App\Exceptions\CannotCancelBilledSaleException;
use App\Exceptions\CannotReverseReversalException;
use App\Exceptions\DecimalOverflowException;
use App\Exceptions\EmptySaleException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidMutationStateException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\InvalidSaleStateException;
use App\Exceptions\InvalidWorkUnitBranchException;
use App\Exceptions\NegativeFeeNotAllowedException;
use App\Exceptions\StockInsufficientException;
use App\Http\Controllers\Controller;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;

/**
 * Base Controller untuk seluruh endpoint modul Sales & Bon Unit Kerja BNI.
 *
 * Menyatukan pengambilan authenticated user dari guard Laravel, konvensi response
 * HTML/JSON, proteksi old input, serta pemetaan domain exception M4.2 tanpa
 * menangkap Throwable/Error secara luas agar kesalahan program tetap menghasilkan HTTP 500.
 */
abstract class BaseSalesController extends Controller
{
    /**
     * Daftar field siklus hidup/kalkulasi yang tidak boleh disimpan ke old input sesi.
     *
     * @var array<int, string>
     */
    private const UNSAFE_OLD_INPUT_FIELDS = [
        'transaction_type',
        'status',
        'sale_number',
        'billing_status',
        'customer_name',
        'created_by',
        'posted_at',
        'posted_by',
        'cancelled_at',
        'cancelled_by',
        'stock_mutation_id',
        'total_selling_amount',
        'total_cooperative_amount',
        'total_fee_amount',
        'fee_amount',
        'subtotal_selling_price',
        'subtotal_cooperative_price',
        'subtotal_fee',
        'item_type',
        'item_name_snapshot',
        'item_code_snapshot',
        'unit_name_snapshot',
        'unit_id',
    ];

    protected function authenticatedUser(): User
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(401, 'Autentikasi pengguna diperlukan untuk mengakses modul Sales & Bon.');
        }

        return $user;
    }

    /**
     * Menjalankan aksi mutasi Domain Service dengan pemetaan domain exception terstandarisasi.
     *
     * @param  Closure(): (RedirectResponse|JsonResponse)  $callback
     */
    protected function executeDomainAction(Request $request, Closure $callback): RedirectResponse|JsonResponse
    {
        try {
            return $callback();
        } catch (ModelNotFoundException) {
            return $this->notFoundResponse($request);
        } catch (
            InvalidSaleStateException
            |CannotCancelBilledSaleException
            |InvalidMutationStateException
            |CannotReverseReversalException
            |AlreadyReversedException $e
        ) {
            return $this->conflictResponse($request, $e->getMessage());
        } catch (StockInsufficientException $e) {
            $message = 'Stok barang fisik tidak mencukupi untuk memproses transaksi Bon ini. ' . $e->getMessage();

            return $this->domainValidationResponse($request, $message, 'stock', 'stock_insufficient');
        } catch (InvalidWorkUnitBranchException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'work_unit_id', 'domain_validation');
        } catch (EmptySaleException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'items', 'domain_validation');
        } catch (InactiveProductException|InvalidProductTypeException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'product_id', 'domain_validation');
        } catch (NegativeFeeNotAllowedException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'selling_price', 'domain_validation');
        } catch (DecimalOverflowException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'selling_price', 'decimal_overflow');
        } catch (InvalidArgumentException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'sale', 'invalid_argument');
        }
    }

    protected function notFoundResponse(Request $request): JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data transaksi Bon atau item rincian tidak ditemukan.',
            ], 404);
        }

        abort(404, 'Data transaksi Bon atau item rincian tidak ditemukan.');
    }

    protected function conflictResponse(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message'    => $message,
                'error_type' => 'state_conflict',
            ], 409);
        }

        return redirect()->back()
            ->withInput($this->safeOldInput($request))
            ->with('error', $message);
    }

    protected function domainValidationResponse(
        Request $request,
        string $message,
        string $errorKey,
        string $errorType
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message'    => $message,
                'error_type' => $errorType,
                'errors'     => [$errorKey => [$message]],
            ], 422);
        }

        return redirect()->back()
            ->withInput($this->safeOldInput($request))
            ->withErrors([$errorKey => $message])
            ->with('error', $message);
    }

    /**
     * Mengembalikan input lama tanpa field sensitif siklus hidup atau hasil kalkulasi.
     *
     * @return array<string, mixed>
     */
    protected function safeOldInput(Request $request): array
    {
        return $request->except(self::UNSAFE_OLD_INPUT_FIELDS);
    }

    protected function redirectToSale(int $saleId, string $successMessage): RedirectResponse
    {
        $redirect = Route::has('sales.show')
            ? redirect()->route('sales.show', $saleId)
            : redirect()->to("/sales/{$saleId}");

        return $redirect->with('success', $successMessage);
    }

    protected function redirectToSalesIndex(string $successMessage): RedirectResponse
    {
        $redirect = Route::has('sales.index')
            ? redirect()->route('sales.index')
            : redirect()->to('/sales');

        return $redirect->with('success', $successMessage);
    }
}

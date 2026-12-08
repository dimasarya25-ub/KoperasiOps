<?php

namespace App\Http\Controllers\Billing;

use App\Exceptions\DecimalOverflowException;
use App\Exceptions\DuplicateDocumentNumberException;
use App\Exceptions\EmptyInvoiceException;
use App\Exceptions\IncompleteBonSelectionException;
use App\Exceptions\InvalidDocumentSequenceException;
use App\Exceptions\InvalidInvoiceStateException;
use App\Exceptions\InvoiceBranchMismatchException;
use App\Exceptions\SaleItemAlreadyClaimedException;
use App\Exceptions\StaleInvoiceCandidateException;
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
 * Base Controller untuk seluruh endpoint modul Billing Phase 5.
 *
 * Menyatukan pengambilan authenticated user, konvensi response HTTP,
 * proteksi old input, serta pemetaan deterministik domain exception P5.2
 * ke pesan Bahasa Indonesia tanpa menangkap Throwable secara luas.
 */
abstract class BaseBillingController extends Controller
{
    /**
     * Daftar field siklus hidup/kalkulasi yang tidak boleh disimpan ke old input sesi.
     *
     * @var array<int, string>
     */
    private const UNSAFE_OLD_INPUT_FIELDS = [
        'invoice_number',
        'formatted_number',
        'document_year',
        'document_type',
        'branch_name_snapshot',
        'branch_code_snapshot',
        'status',
        'payment_status',
        'total_selling_amount',
        'total_cooperative_amount',
        'total_fee_amount',
        'created_by',
        'issued_by',
        'issued_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
        'active_sale_item_id',
    ];

    protected function authenticatedUser(): User
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            abort(401, 'Autentikasi pengguna diperlukan untuk mengakses modul Penagihan.');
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
        } catch (InvalidInvoiceStateException $e) {
            return $this->conflictResponse($request, $e->getMessage(), 'state_conflict');
        } catch (SaleItemAlreadyClaimedException $e) {
            return $this->conflictResponse($request, $e->getMessage(), 'already_claimed');
        } catch (DuplicateDocumentNumberException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'sequence_number', 'duplicate_document_number');
        } catch (InvalidDocumentSequenceException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'sequence_number', 'invalid_document_number');
        } catch (EmptyInvoiceException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'sale_ids', 'empty_invoice');
        } catch (IncompleteBonSelectionException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'sale_ids', 'whole_bon_violation');
        } catch (InvoiceBranchMismatchException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'branch_id', 'branch_mismatch');
        } catch (StaleInvoiceCandidateException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'sale_ids', 'stale_candidate');
        } catch (DecimalOverflowException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'invoice', 'decimal_overflow');
        } catch (InvalidArgumentException $e) {
            return $this->domainValidationResponse($request, $e->getMessage(), 'invoice', 'invalid_argument');
        }
    }

    protected function notFoundResponse(Request $request): JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message'    => 'Data invoice atau Bon sumber tidak ditemukan.',
                'error_type' => 'not_found',
            ], 404);
        }

        abort(404, 'Data invoice atau Bon sumber tidak ditemukan.');
    }

    protected function conflictResponse(
        Request $request,
        string $message,
        string $errorType = 'state_conflict'
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message'    => $message,
                'error_type' => $errorType,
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
     * @return array<string, mixed>
     */
    protected function safeOldInput(Request $request): array
    {
        return $request->except(self::UNSAFE_OLD_INPUT_FIELDS);
    }

    protected function redirectToInvoice(int $invoiceId, string $successMessage): RedirectResponse
    {
        $redirect = Route::has('billing.invoices.show')
            ? redirect()->route('billing.invoices.show', $invoiceId)
            : redirect()->to("/billing/invoices/{$invoiceId}");

        return $redirect->with('success', $successMessage);
    }

    protected function redirectToInvoicesIndex(string $successMessage): RedirectResponse
    {
        $redirect = Route::has('billing.invoices.index')
            ? redirect()->route('billing.invoices.index')
            : redirect()->to('/billing/invoices');

        return $redirect->with('success', $successMessage);
    }
}


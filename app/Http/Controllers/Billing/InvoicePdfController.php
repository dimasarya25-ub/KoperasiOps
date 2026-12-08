<?php

namespace App\Http\Controllers\Billing;

use App\Exceptions\InvalidInvoiceStateException;
use App\Models\Invoice;
use App\Services\Documents\InvoicePdfDataBuilder;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Controller generasi on-demand PDF Nota Tagihan (P6.1).
 *
 * Hanya mengizinkan invoice berstatus 'issued' dan tidak pernah mengubah data
 * invoice, item, Bon sumber, maupun sequence nomor dokumen.
 */
class InvoicePdfController extends BaseBillingController
{
    public function __construct(
        protected InvoicePdfDataBuilder $dataBuilder
    ) {}

    public function __invoke(Request $request, int $invoice): Response|RedirectResponse|JsonResponse
    {
        $this->authenticatedUser();

        $record = Invoice::query()
            ->with([
                'branch',
                'items' => fn ($q) => $q->orderBy('id', 'asc'),
                'items.workUnit',
            ])
            ->find($invoice);

        if (!$record) {
            return $this->notFoundResponse($request);
        }

        try {
            $data = $this->dataBuilder->build($record);
        } catch (InvalidInvoiceStateException $e) {
            if ($request->expectsJson()) {
                return $this->conflictResponse($request, $e->getMessage(), 'state_conflict');
            }

            return redirect()->route('billing.invoices.show', $record->id)
                ->with('error', $e->getMessage());
        }

        $pdf = Pdf::loadView('billing.invoices.pdf', $data)
            ->setPaper('a4', 'landscape')
            ->setOption('isRemoteEnabled', false)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'DejaVu Sans');

        if ($request->boolean('download')) {
            return $pdf->download($data['filename']);
        }

        return $pdf->stream($data['filename']);
    }
}

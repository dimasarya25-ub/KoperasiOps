<?php

namespace App\Http\Requests\Sales;

/**
 * Validasi HTTP untuk pembatalan (cancellation) transaksi Bon berstatus posted.
 */
class CancelSaleRequest extends BaseSaleRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(['cancellation_reason']),
            [
                'cancellation_reason' => [
                    'required',
                    'string',
                    'max:1000',
                    $this->nonWhitespaceStringClosure('Alasan pembatalan (cancellation_reason)'),
                ],
            ]
        );
    }

    /**
     * Mengembalikan alasan pembatalan yang tervalidasi dan di-trim untuk SaleCancellationService::cancelSale().
     */
    public function cancellationReason(): string
    {
        return trim((string) $this->validated('cancellation_reason'));
    }
}


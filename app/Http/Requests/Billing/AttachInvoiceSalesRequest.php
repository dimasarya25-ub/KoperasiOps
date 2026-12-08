<?php

namespace App\Http\Requests\Billing;

/**
 * Validasi HTTP untuk penambahan satu atau beberapa Bon utuh ke dalam draft invoice.
 */
class AttachInvoiceSalesRequest extends BaseBillingRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'sale_ids'   => ['required', 'array', 'min:1'],
                'sale_ids.*' => ['required', $this->positiveIntegerClosure(), 'distinct'],
            ]
        );
    }

    /**
     * @return array<int, int|string>
     */
    public function saleIds(): array
    {
        return $this->validated('sale_ids');
    }
}


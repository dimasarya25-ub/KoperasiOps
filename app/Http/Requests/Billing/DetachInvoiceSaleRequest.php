<?php

namespace App\Http\Requests\Billing;

/**
 * Validasi HTTP untuk pengeluaran satu Bon secara utuh dari draft invoice.
 */
class DetachInvoiceSaleRequest extends BaseBillingRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'route_invoice_id' => $this->route('invoice'),
            'route_sale_id'    => $this->route('sale'),
        ]);
    }

    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'route_invoice_id' => ['required', $this->positiveIntegerClosure()],
                'route_sale_id'    => ['required', $this->positiveIntegerClosure()],
            ]
        );
    }
}


<?php

namespace App\Http\Requests\Billing;

/**
 * Validasi HTTP untuk pembuatan draft invoice baru (Whole-Bon Billing).
 */
class StoreInvoiceDraftRequest extends BaseBillingRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'branch_id'    => ['required', $this->positiveIntegerClosure()],
                'invoice_date' => $this->strictDateRules(true),
                'period_start' => ['nullable', 'string', 'date_format:Y-m-d', $this->strictCalendarDateClosure()],
                'period_end'   => ['nullable', 'string', 'date_format:Y-m-d', $this->strictCalendarDateClosure()],
                'subject'      => ['nullable', 'string', 'max:200'],
                'notes'        => ['nullable', 'string', 'max:2000'],
                'sale_ids'     => ['sometimes', 'array'],
                'sale_ids.*'   => ['required', $this->positiveIntegerClosure(), 'distinct'],
            ]
        );
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $this->validateDateRange($validator, 'period_start', 'period_end', 'Periode tagihan');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function servicePayload(): array
    {
        return $this->safe()->only([
            'branch_id',
            'invoice_date',
            'period_start',
            'period_end',
            'subject',
            'notes',
            'sale_ids',
        ]);
    }
}


<?php

namespace App\Http\Requests\Billing;

/**
 * Validasi HTTP untuk pembaruan metadata header draft invoice.
 */
class UpdateInvoiceDraftRequest extends BaseBillingRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'branch_id'    => ['sometimes', 'required', $this->positiveIntegerClosure()],
                'invoice_date' => $this->strictDateRules(false),
                'period_start' => ['sometimes', 'nullable', 'string', 'date_format:Y-m-d', $this->strictCalendarDateClosure()],
                'period_end'   => ['sometimes', 'nullable', 'string', 'date_format:Y-m-d', $this->strictCalendarDateClosure()],
                'subject'      => ['sometimes', 'nullable', 'string', 'max:200'],
                'notes'        => ['sometimes', 'nullable', 'string', 'max:2000'],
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
        ]);
    }
}


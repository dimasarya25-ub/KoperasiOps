<?php

namespace App\Http\Requests\Billing;

/**
 * Validasi filter query untuk daftar kandidat Bon tagihan.
 */
class FilterInvoiceCandidatesRequest extends BaseBillingRequest
{
    public function rules(): array
    {
        return [
            'branch_id'    => ['nullable', $this->positiveIntegerClosure()],
            'work_unit_id' => ['nullable', $this->positiveIntegerClosure()],
            'date_from'    => ['nullable', 'string', 'date_format:Y-m-d', $this->strictCalendarDateClosure()],
            'date_to'      => ['nullable', 'string', 'date_format:Y-m-d', $this->strictCalendarDateClosure()],
            'q'            => ['nullable', 'string', 'max:100'],
            'sale_number'  => ['nullable', 'string', 'max:100'],
            'pic_name'     => ['nullable', 'string', 'max:100'],
            'per_page'     => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $this->validateDateRange($validator, 'date_from', 'date_to', 'Rentang tanggal kandidat');
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function filterPayload(): array
    {
        return $this->safe()->only([
            'branch_id',
            'work_unit_id',
            'date_from',
            'date_to',
            'q',
            'sale_number',
            'pic_name',
        ]);
    }

    public function perPage(): int
    {
        $perPage = $this->validated('per_page');

        return $perPage !== null ? (int) $perPage : 25;
    }
}


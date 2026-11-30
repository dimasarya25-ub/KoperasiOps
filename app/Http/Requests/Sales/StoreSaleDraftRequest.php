<?php

namespace App\Http\Requests\Sales;

/**
 * Validasi HTTP untuk pembuatan transaksi Bon berstatus draft.
 */
class StoreSaleDraftRequest extends BaseSaleRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            $this->prohibitedNestedItemRules(),
            [
                'transaction_date'          => $this->strictDateRules(true),
                'transaction_at'            => ['nullable', 'string', $this->strictDateTimeClosure()],
                'physical_bon_number'       => ['nullable', 'string', 'max:100'],
                'branch_id'                 => ['nullable', 'integer', 'min:1'],
                'work_unit_id'              => ['nullable', 'integer', 'min:1'],
                'pic_name'                  => ['nullable', 'string', 'max:100'],
                'notes'                     => ['nullable', 'string', 'max:1000'],
                'items'                     => ['sometimes', 'array'],
                'items.*'                   => ['required', 'array'],
                'items.*.product_id'        => ['required', 'integer', 'min:1', 'distinct'],
                'items.*.quantity'          => ['required', $this->positiveIntegerClosure()],
                'items.*.selling_price'     => ['required', $this->decimalPriceClosure(true)],
                'items.*.cooperative_price' => ['required', $this->decimalPriceClosure(false)],
                'items.*.notes'             => ['nullable', 'string', 'max:500'],
            ]
        );
    }

    /**
     * Payload bersih dan aman untuk diteruskan ke SaleDraftService::createDraft().
     *
     * @return array<string, mixed>
     */
    public function servicePayload(): array
    {
        return $this->safe()->only([
            'transaction_date',
            'transaction_at',
            'physical_bon_number',
            'branch_id',
            'work_unit_id',
            'pic_name',
            'notes',
            'items',
        ]);
    }
}


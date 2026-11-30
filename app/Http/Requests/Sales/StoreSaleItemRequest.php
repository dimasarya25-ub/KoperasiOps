<?php

namespace App\Http\Requests\Sales;

/**
 * Validasi HTTP untuk penambahan satu item produk ke draft Bon.
 */
class StoreSaleItemRequest extends BaseSaleRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'sale_id'           => ['prohibited'],
                'product_id'        => ['required', 'integer', 'min:1'],
                'quantity'          => ['required', $this->positiveIntegerClosure()],
                'selling_price'     => ['required', $this->decimalPriceClosure(true)],
                'cooperative_price' => ['required', $this->decimalPriceClosure(false)],
                'notes'             => ['nullable', 'string', 'max:500'],
            ]
        );
    }

    /**
     * Payload bersih dan aman untuk diteruskan ke SaleDraftService::addItem().
     *
     * @return array<string, mixed>
     */
    public function servicePayload(): array
    {
        return $this->safe()->only([
            'product_id',
            'quantity',
            'selling_price',
            'cooperative_price',
            'notes',
        ]);
    }
}


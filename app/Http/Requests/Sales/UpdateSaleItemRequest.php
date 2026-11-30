<?php

namespace App\Http\Requests\Sales;

/**
 * Validasi HTTP untuk pembaruan satu item milik draft Bon.
 */
class UpdateSaleItemRequest extends BaseSaleRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'sale_id'           => ['prohibited'],
                'product_id'        => ['sometimes', 'required', 'integer', 'min:1'],
                'quantity'          => ['sometimes', 'required', $this->positiveIntegerClosure()],
                'selling_price'     => ['sometimes', 'required', $this->decimalPriceClosure(true)],
                'cooperative_price' => ['sometimes', 'required', $this->decimalPriceClosure(false)],
                'notes'             => ['sometimes', 'nullable', 'string', 'max:500'],
            ]
        );
    }

    /**
     * Payload bersih dan aman untuk diteruskan ke SaleDraftService::updateItem().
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


<?php

namespace App\Http\Requests\Sales;

/**
 * Validasi HTTP untuk pembaruan header Bon berstatus draft.
 */
class UpdateSaleDraftRequest extends BaseSaleRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'transaction_date'    => $this->strictDateRules(false),
                'transaction_at'      => ['sometimes', 'nullable', 'string', $this->strictDateTimeClosure()],
                'physical_bon_number' => ['sometimes', 'nullable', 'string', 'max:100'],
                'branch_id'           => ['sometimes', 'nullable', 'integer', 'min:1'],
                'work_unit_id'        => ['sometimes', 'nullable', 'integer', 'min:1'],
                'pic_name'            => ['sometimes', 'nullable', 'string', 'max:100'],
                'notes'               => ['sometimes', 'nullable', 'string', 'max:1000'],
            ]
        );
    }

    /**
     * Payload bersih dan aman untuk diteruskan ke SaleDraftService::updateDraft().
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
        ]);
    }
}


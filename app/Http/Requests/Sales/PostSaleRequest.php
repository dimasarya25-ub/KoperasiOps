<?php

namespace App\Http\Requests\Sales;

/**
 * Validasi HTTP untuk pembukuan (posting) transaksi Bon dari draft menjadi posted.
 */
class PostSaleRequest extends BaseSaleRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'branch_id'        => ['required', 'integer', 'min:1'],
                'work_unit_id'     => ['required', 'integer', 'min:1'],
                'pic_name'         => ['required', 'string', 'max:100', $this->nonWhitespaceStringClosure('Nama penanggung jawab (pic_name)')],
                'transaction_date' => $this->strictDateRules(true),
                'transaction_at'   => ['required', 'string', $this->strictDateTimeClosure()],
            ]
        );
    }

    public function withValidator($validator): void
    {
        parent::withValidator($validator);

        $validator->after(function ($validator) {
            $dateRaw = $this->input('transaction_date');
            $atRaw = $this->input('transaction_at');

            if (!is_string($dateRaw) || !is_string($atRaw)) {
                return;
            }

            $date = $this->parseExplicitOperationalDate($dateRaw);
            $at = $this->parseExplicitOperationalDateTime($atRaw);

            if ($date !== null && $at !== null && $at->toDateString() !== $date->toDateString()) {
                $validator->errors()->add(
                    'transaction_at',
                    "Tanggal kalender transaction_at ({$at->toDateString()}) harus sama dengan transaction_date ({$date->toDateString()}) dalam zona waktu Asia/Jakarta."
                );
            }
        });
    }

    /**
     * Payload bersih dan aman untuk diteruskan ke SalePostingService::postSale().
     *
     * @return array<string, mixed>
     */
    public function servicePayload(): array
    {
        return $this->safe()->only([
            'branch_id',
            'work_unit_id',
            'pic_name',
            'transaction_date',
            'transaction_at',
        ]);
    }
}

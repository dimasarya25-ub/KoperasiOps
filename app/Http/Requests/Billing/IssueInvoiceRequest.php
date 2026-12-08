<?php

namespace App\Http\Requests\Billing;

use Closure;

/**
 * Validasi HTTP untuk penerbitan (issuance) draft invoice secara atomik (`TBD-07 DECIDED`).
 *
 * Ketentuan keamanan & bisnis:
 * - Menerima HANYA 3 digit nomor urut manual (`sequence_number`: '001'..'999') dengan leading zero utuh.
 * - Melarang keras suplai `invoice_number` lengkap, `formatted_number`, `document_year`,
 *   `document_type`, `sequence_key`, `sequence_period`, serta field lifecycle lainnya;
 *   prefix `TLA/KSC/` dan tahun dokumen (`invoice_date`) dibentuk sepenuhnya oleh backend.
 */
class IssueInvoiceRequest extends BaseBillingRequest
{
    public function rules(): array
    {
        return array_merge(
            $this->prohibitedLifecycleRules(),
            [
                'sequence_number' => [
                    'required',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        if (!is_string($value) || preg_match('/^\d{3}$/', $value) !== 1) {
                            $fail('Nomor dokumen harus tepat 3 digit angka (001–999), misalnya 005.');
                            return;
                        }

                        $numeric = (int) $value;
                        if ($numeric < 1 || $numeric > 999) {
                            $fail('Nomor dokumen harus berada pada rentang 001 sampai 999.');
                        }
                    },
                ],
            ]
        );
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'sequence_number.required' => 'Nomor dokumen 3 digit (001–999) wajib diisi sebelum menerbitkan invoice.',
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function servicePayload(): array
    {
        return [
            'sequence_number' => (string) $this->input('sequence_number'),
        ];
    }
}

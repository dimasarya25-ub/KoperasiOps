<?php

namespace App\Http\Requests\Billing;

use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Throwable;

/**
 * Base FormRequest untuk validasi input HTTP modul Billing Phase 5.
 *
 * Memisahkan validasi format HTTP (tipe data, format tanggal YYYY-MM-DD eksplisit,
 * proteksi field siklus hidup/kalkulasi/snapshot, serta penolakan pemilihan item parsial)
 * dari logika bisnis yang tetap dijalankan oleh Domain Services P5.2.
 */
abstract class BaseBillingRequest extends FormRequest
{
    public const OPERATIONAL_TIMEZONE = 'Asia/Jakarta';

    /**
     * Field siklus hidup, kalkulasi finansial, dan parameter parsial yang tidak boleh dikontrol request.
     *
     * @var array<int, string>
     */
    protected const PROHIBITED_LIFECYCLE_FIELDS = [
        'invoice_number',
        'formatted_number',
        'document_year',
        'document_type',
        'branch_name_snapshot',
        'branch_code_snapshot',
        'status',
        'payment_status',
        'total_selling_amount',
        'total_cooperative_amount',
        'total_fee_amount',
        'created_by',
        'issued_by',
        'issued_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
        'items',
        'sale_items',
        'sale_item_id',
        'sale_item_ids',
        'active_sale_item_id',
        'selling_price',
        'cooperative_price',
        'fee_amount',
        'subtotal_selling_price',
        'subtotal_cooperative_price',
        'subtotal_fee',
        'sequence_key',
        'sequence_period',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan prohibited untuk mencegah kontrol langsung field siklus hidup/kalkulasi/parsial.
     *
     * @param  array<int, string>  $except
     * @return array<string, array<int, string>>
     */
    protected function prohibitedLifecycleRules(array $except = []): array
    {
        $rules = [];
        foreach (self::PROHIBITED_LIFECYCLE_FIELDS as $field) {
            if (!in_array($field, $except, true)) {
                $rules[$field] = ['prohibited'];
            }
        }

        return $rules;
    }

    /**
     * Validasi format tanggal wajib/opsional YYYY-MM-DD yang eksplisit.
     *
     * @return array<int, mixed>
     */
    protected function strictDateRules(bool $required): array
    {
        return [
            $required ? 'required' : 'sometimes',
            ...($required ? [] : ['required']),
            'string',
            'date_format:Y-m-d',
            $this->strictCalendarDateClosure(),
        ];
    }

    protected function strictCalendarDateClosure(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
                $fail("Format {$attribute} harus menggunakan tanggal eksplisit YYYY-MM-DD.");
                return;
            }

            if ($this->parseExplicitOperationalDate($value) === null) {
                $fail("{$attribute} bukan tanggal kalender yang valid.");
            }
        };
    }

    protected function positiveIntegerClosure(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (is_bool($value) || is_float($value)) {
                $fail("{$attribute} harus berupa bilangan bulat positif, bukan pecahan atau boolean.");
                return;
            }

            if (is_int($value)) {
                if ($value < 1) {
                    $fail("{$attribute} harus berupa bilangan bulat positif minimal 1.");
                }
                return;
            }

            if (!is_string($value) || preg_match('/^\d+$/', $value) !== 1) {
                $fail("{$attribute} harus berupa bilangan bulat positif minimal 1.");
                return;
            }

            if (ltrim($value, '0') === '') {
                $fail("{$attribute} harus berupa bilangan bulat positif minimal 1.");
            }
        };
    }

    protected function validateDateRange($validator, string $startKey, string $endKey, string $label): void
    {
        $startRaw = $this->input($startKey);
        $endRaw = $this->input($endKey);

        if (!is_string($startRaw) || !is_string($endRaw) || trim($startRaw) === '' || trim($endRaw) === '') {
            return;
        }

        $start = $this->parseExplicitOperationalDate($startRaw);
        $end = $this->parseExplicitOperationalDate($endRaw);

        if ($start !== null && $end !== null && $start->gt($end)) {
            $validator->errors()->add(
                $endKey,
                "{$label}: tanggal akhir ({$endKey}) tidak boleh lebih awal dari tanggal awal ({$startKey})."
            );
        }
    }

    protected function parseExplicitOperationalDate(string $value): ?Carbon
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $value, self::OPERATIONAL_TIMEZONE);
            $errors = Carbon::getLastErrors();
        } catch (Throwable) {
            return null;
        }

        if (
            !$parsed
            || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $parsed->format('Y-m-d') !== $value
        ) {
            return null;
        }

        return $parsed->startOfDay();
    }

    public function messages(): array
    {
        return [
            '*.prohibited' => 'Field :attribute dikelola oleh sistem dan tidak boleh dikirim melalui request.',
        ];
    }
}


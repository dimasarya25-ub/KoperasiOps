<?php

namespace App\Http\Requests\Sales;

use Carbon\Carbon;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Throwable;

/**
 * Base FormRequest untuk validasi input HTTP modul Sales & Bon Unit Kerja BNI.
 *
 * Memisahkan validasi format HTTP (tipe data, format tanggal/waktu Asia/Jakarta,
 * format nominal desimal aman tanpa float, struktur array, dan proteksi field sensitif)
 * dari aturan bisnis domain yang tetap dimiliki oleh Domain Services M4.2.
 */
abstract class BaseSaleRequest extends FormRequest
{
    public const MAX_DECIMAL = '9999999999999.99';

    public const OPERATIONAL_TIMEZONE = 'Asia/Jakarta';

    /**
     * Format datetime eksplisit yang diterima dari HTML datetime-local / input operasional.
     *
     * @var array<int, string>
     */
    protected const EXPLICIT_DATETIME_FORMATS = [
        'Y-m-d\TH:i',
        'Y-m-d\TH:i:s',
        'Y-m-d H:i',
        'Y-m-d H:i:s',
    ];

    /**
     * Field siklus hidup & hasil kalkulasi pada header/item yang tidak boleh dikontrol request.
     *
     * @var array<int, string>
     */
    protected const PROHIBITED_LIFECYCLE_FIELDS = [
        'transaction_type',
        'status',
        'sale_number',
        'billing_status',
        'customer_name',
        'created_by',
        'posted_at',
        'posted_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'total_selling_amount',
        'total_cooperative_amount',
        'total_fee_amount',
        'stock_mutation_id',
        'fee_amount',
        'subtotal_selling_price',
        'subtotal_cooperative_price',
        'subtotal_fee',
        'item_type',
        'item_name_snapshot',
        'item_code_snapshot',
        'unit_name_snapshot',
        'unit_id',
    ];

    /**
     * Field turunan/snapshot pada item array yang tidak boleh disuplai request.
     *
     * @var array<int, string>
     */
    protected const PROHIBITED_ITEM_FIELDS = [
        'sale_id',
        'unit_id',
        'item_type',
        'item_name_snapshot',
        'item_code_snapshot',
        'unit_name_snapshot',
        'fee_amount',
        'subtotal_selling_price',
        'subtotal_cooperative_price',
        'subtotal_fee',
        'billing_status',
        'stock_mutation_id',
    ];

    public function authorize(): bool
    {
        return true;
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $raw = $this->all();
            if (
                array_key_exists('transaction_at', $raw)
                && is_string($raw['transaction_at'])
                && trim($raw['transaction_at']) === ''
            ) {
                $validator->errors()->add(
                    'transaction_at',
                    'transaction_at tidak boleh berupa string kosong; kirim null jika belum diisi pada draft atau format tanggal-jam eksplisit.'
                );
            }
        });
    }

    /**
     * Aturan prohibited untuk mencegah kontrol langsung field siklus hidup/kalkulasi.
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
     * Aturan prohibited untuk mencegah kontrol langsung field turunan di dalam array items.*.
     *
     * @return array<string, array<int, string>>
     */
    protected function prohibitedNestedItemRules(): array
    {
        $rules = [];
        foreach (self::PROHIBITED_ITEM_FIELDS as $field) {
            $rules["items.*.{$field}"] = ['prohibited'];
        }

        return $rules;
    }

    /**
     * Validasi format YYYY-MM-DD ketat dan kalender valid (tanpa kata relatif/ambiguitas).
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

    /**
     * Validasi format datetime eksplisit (HTML datetime-local / spasi) dalam Asia/Jakarta.
     */
    protected function strictDateTimeClosure(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (!is_string($value) || trim($value) === '') {
                $fail("{$attribute} wajib menyertakan tanggal dan waktu kejadian yang valid.");
                return;
            }

            if ($this->parseExplicitOperationalDateTime($value) === null) {
                $fail("{$attribute} harus menggunakan format tanggal dan jam eksplisit (YYYY-MM-DDTHH:MM atau YYYY-MM-DD HH:MM:SS) tanpa format relatif maupun suffix timezone.");
            }
        };
    }

    protected function strictCalendarDateClosure(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (!is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
                $fail("{$attribute} harus menggunakan format tanggal YYYY-MM-DD yang eksplisit.");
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
                if ($value < 1 || bccomp((string) $value, '4294967295', 0) > 0) {
                    $fail("{$attribute} harus berada di antara 1 sampai 4294967295.");
                }
                return;
            }

            if (!is_string($value) || preg_match('/^\d+$/', $value) !== 1) {
                $fail("{$attribute} harus berupa bilangan bulat positif minimal 1.");
                return;
            }

            $trimmed = ltrim($value, '0');
            if ($trimmed === '' || bccomp($trimmed, '4294967295', 0) > 0) {
                $fail("{$attribute} harus berada di antara 1 sampai 4294967295.");
            }
        };
    }

    protected function decimalPriceClosure(bool $mustBePositive): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($mustBePositive): void {
            if (is_float($value) || is_bool($value)) {
                $fail("{$attribute} harus berupa angka desimal string atau integer yang valid, bukan tipe float.");
                return;
            }

            if (!is_int($value) && !is_string($value)) {
                $fail("{$attribute} harus berupa nominal angka desimal yang valid.");
                return;
            }

            $str = (string) $value;
            if (preg_match('/^-?\d+(?:\.\d{1,2})?$/', $str) !== 1) {
                $fail("{$attribute} harus berupa nominal desimal valid dengan maksimal 2 angka di belakang koma.");
                return;
            }

            if (str_starts_with($str, '-')) {
                $fail("{$attribute} tidak boleh bernilai negatif.");
                return;
            }

            $normalized = bcadd($str, '0.00', 2);

            if ($mustBePositive && bccomp($normalized, '0.00', 2) <= 0) {
                $fail("{$attribute} harus lebih besar dari nol.");
                return;
            }

            if (bccomp($normalized, self::MAX_DECIMAL, 2) > 0) {
                $fail("{$attribute} melebihi batas maksimum kapasitas kolom Rp 9.999.999.999.999,99.");
            }
        };
    }

    protected function nonWhitespaceStringClosure(string $label): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($label): void {
            if (!is_string($value) || trim($value) === '') {
                $fail("{$label} tidak boleh kosong atau hanya berisi spasi.");
            }
        };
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

    protected function parseExplicitOperationalDateTime(string $value): ?Carbon
    {
        $trimmed = trim($value);
        if ($trimmed === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
            return null;
        }

        foreach (self::EXPLICIT_DATETIME_FORMATS as $format) {
            try {
                $parsed = Carbon::createFromFormat('!' . $format, $trimmed, self::OPERATIONAL_TIMEZONE);
                $errors = Carbon::getLastErrors();
            } catch (Throwable) {
                continue;
            }

            if (
                $parsed
                && (!is_array($errors) || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
                && $parsed->format($format) === $trimmed
            ) {
                return $parsed;
            }
        }

        return null;
    }

    public function messages(): array
    {
        return [
            '*.prohibited' => 'Field :attribute dikelola oleh sistem dan tidak boleh dikirim melalui request.',
            'items.*.*.prohibited' => 'Field :attribute pada item dikelola oleh sistem dan tidak boleh dikirim melalui request.',
        ];
    }
}

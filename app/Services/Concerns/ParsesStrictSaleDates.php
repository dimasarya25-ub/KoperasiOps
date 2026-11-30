<?php

namespace App\Services\Concerns;

use Carbon\Carbon;
use DateTimeInterface;
use InvalidArgumentException;
use Throwable;

/**
 * Parser tanggal dan datetime eksplisit untuk domain Sales/Bon.
 *
 * Mencegah konversi diam-diam string tanggal saja menjadi pukul 00:00:00,
 * kata relatif ('today', 'tomorrow', 'yesterday'), format ambigu, maupun
 * pergeseran timezone implisit.
 *
 * Catatan keterbatasan: Nilai yang sudah berwujud DateTimeInterface dari caller
 * tidak menyimpan informasi apakah sumber awalnya berasal dari string tanggal saja
 * atau datetime lengkap sebelum dikonstruksi; oleh karena itu validasi string ketat
 * wajib ditegakkan pada FormRequest dan method parser string sebelum konversi.
 */
trait ParsesStrictSaleDates
{
    /**
     * Format datetime eksplisit yang diterima (termasuk HTML datetime-local).
     *
     * @var array<int, string>
     */
    private const STRICT_DATETIME_FORMATS = [
        'Y-m-d H:i:s',
        'Y-m-d H:i',
        'Y-m-d\TH:i:s',
        'Y-m-d\TH:i',
    ];

    private function parseStrictDate(mixed $value, string $fieldName): Carbon
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value)->startOfDay();
        }

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException("Field {$fieldName} wajib diisi dengan format YYYY-MM-DD.");
        }

        $trimmed = trim($value);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) !== 1) {
            throw new InvalidArgumentException(
                "Format {$fieldName} harus eksplisit YYYY-MM-DD (diterima: '{$value}')."
            );
        }

        try {
            $parsed = Carbon::createFromFormat('!Y-m-d', $trimmed);
            $errors = Carbon::getLastErrors();
        } catch (Throwable $e) {
            throw new InvalidArgumentException("Tanggal {$fieldName} '{$value}' tidak valid.", 0, $e);
        }

        if (
            !$parsed
            || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $parsed->format('Y-m-d') !== $trimmed
        ) {
            throw new InvalidArgumentException("Tanggal {$fieldName} '{$value}' tidak valid pada kalender.");
        }

        return $parsed->startOfDay();
    }

    private function parseStrictDateTime(mixed $value, string $fieldName, bool $required): ?Carbon
    {
        if ($value === null) {
            if ($required) {
                throw new InvalidArgumentException(
                    "Waktu kejadian transaksi ({$fieldName}) wajib diisi saat posting (TBD-15)."
                );
            }

            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException(
                "Field {$fieldName} tidak boleh kosong dan wajib menyertakan tanggal serta waktu eksplisit (TBD-15)."
            );
        }

        $trimmed = trim($value);

        // Tolak string tanggal saja agar tidak pernah terkonversi diam-diam ke 00:00:00
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
            throw new InvalidArgumentException(
                "{$fieldName} wajib menyertakan jam kejadian transaksi (tanggal dan waktu), bukan tanggal saja (TBD-15)."
            );
        }

        foreach (self::STRICT_DATETIME_FORMATS as $format) {
            try {
                $parsed = Carbon::createFromFormat('!' . $format, $trimmed);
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

        throw new InvalidArgumentException(
            "Format {$fieldName} '{$value}' tidak valid. Gunakan format eksplisit YYYY-MM-DD HH:MM:SS atau YYYY-MM-DDTHH:MM tanpa format relatif maupun suffix timezone."
        );
    }
}


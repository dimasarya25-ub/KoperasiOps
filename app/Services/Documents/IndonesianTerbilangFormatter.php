<?php

namespace App\Services\Documents;

use InvalidArgumentException;

/**
 * Konverter nominal Rupiah ke teks Terbilang Bahasa Indonesia berbasis string/BCMath (tanpa float).
 */
class IndonesianTerbilangFormatter
{
    /**
     * @var array<int, string>
     */
    private const UNITS = [
        '',
        'Satu',
        'Dua',
        'Tiga',
        'Empat',
        'Lima',
        'Enam',
        'Tujuh',
        'Delapan',
        'Sembilan',
        'Sepuluh',
        'Sebelas',
    ];

    /**
     * @var array<int, string>
     */
    private const SCALES = [
        '',
        'Ribu',
        'Juta',
        'Miliar',
        'Triliun',
        'Kuadriliun',
    ];

    /**
     * Mengubah nominal desimal string (mis. "1420000.00") menjadi Terbilang Bahasa Indonesia.
     *
     * @throws InvalidArgumentException
     */
    public function format(string $amount): string
    {
        $trimmed = trim($amount);
        if (!preg_match('/^(-)?(\d+)(?:\.(\d+))?$/', $trimmed, $matches)) {
            throw new InvalidArgumentException("Nominal tidak valid untuk konversi terbilang: [{$amount}].");
        }

        $isNegative = ($matches[1] ?? '') === '-';
        $integerPart = ltrim($matches[2], '0');
        if ($integerPart === '') {
            $integerPart = '0';
        }

        $fractionRaw = $matches[3] ?? '';
        $fractionPadded = str_pad(substr($fractionRaw, 0, 2), 2, '0', STR_PAD_RIGHT);
        $cents = ltrim($fractionPadded, '0');

        $words = $integerPart === '0' ? 'Nol' : $this->convertIntegerString($integerPart);
        $result = ($isNegative && ($integerPart !== '0' || $cents !== '') ? 'Minus ' : '') . $words . ' Rupiah';

        if ($cents !== '') {
            $result .= ' ' . $this->convertIntegerString($cents) . ' Sen';
        }

        return $result;
    }

    /**
     * Memformat angka desimal string menjadi string Rupiah tanpa konversi float.
     */
    public function formatRupiah(?string $amount, bool $withPrefix = true, string $nullLabel = '—'): string
    {
        if ($amount === null || trim($amount) === '') {
            return $nullLabel;
        }

        $trimmed = trim($amount);
        if (!preg_match('/^(-)?(\d+)(?:\.(\d+))?$/', $trimmed, $matches)) {
            throw new InvalidArgumentException("Nominal Rupiah tidak valid: [{$amount}].");
        }

        $isNegative = ($matches[1] ?? '') === '-';
        $intPart = ltrim($matches[2], '0');
        if ($intPart === '') {
            $intPart = '0';
        }

        $decPart = str_pad(substr($matches[3] ?? '', 0, 2), 2, '0', STR_PAD_RIGHT);
        $groupedInt = preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $intPart);

        $prefix = $withPrefix ? ($isNegative ? '-Rp ' : 'Rp ') : ($isNegative ? '-' : '');

        return $prefix . $groupedInt . ',' . $decPart;
    }

    private function convertIntegerString(string $digits): string
    {
        $maxSupportedDigits = count(self::SCALES) * 3;
        if (strlen($digits) > $maxSupportedDigits) {
            throw new InvalidArgumentException('Nominal melebihi batas skala terbilang yang didukung.');
        }

        $padded = str_pad($digits, (int) (ceil(strlen($digits) / 3) * 3), '0', STR_PAD_LEFT);
        $groups = str_split($padded, 3);
        $totalGroups = count($groups);

        $parts = [];

        foreach ($groups as $index => $group) {
            $value = (int) $group;
            if ($value === 0) {
                continue;
            }

            $scaleIndex = $totalGroups - 1 - $index;

            if ($scaleIndex === 1 && $value === 1) {
                $parts[] = 'Seribu';
                continue;
            }

            $chunkWords = $this->convertThreeDigits($value);
            $scaleWord = self::SCALES[$scaleIndex] ?? '';

            $parts[] = trim($chunkWords . ($scaleWord !== '' ? ' ' . $scaleWord : ''));
        }

        return implode(' ', $parts);
    }

    private function convertThreeDigits(int $number): string
    {
        $parts = [];

        $hundreds = intdiv($number, 100);
        $remainder = $number % 100;

        if ($hundreds === 1) {
            $parts[] = 'Seratus';
        } elseif ($hundreds > 1) {
            $parts[] = self::UNITS[$hundreds] . ' Ratus';
        }

        if ($remainder > 0) {
            if ($remainder < 12) {
                $parts[] = self::UNITS[$remainder];
            } elseif ($remainder < 20) {
                $parts[] = self::UNITS[$remainder - 10] . ' Belas';
            } else {
                $tens = intdiv($remainder, 10);
                $ones = $remainder % 10;
                $parts[] = self::UNITS[$tens] . ' Puluh';
                if ($ones > 0) {
                    $parts[] = self::UNITS[$ones];
                }
            }
        }

        return implode(' ', $parts);
    }
}

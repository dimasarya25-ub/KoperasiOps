<?php

namespace App\Services;

use App\Exceptions\DecimalOverflowException;
use App\Models\SaleItem;
use InvalidArgumentException;

/**
 * Helper perhitungan finansial dan pemetaan snapshot untuk domain Billing Phase 5.
 *
 * Seluruh kalkulasi total menggunakan BCMath skala 2 tanpa konversi float,
 * mempertahankan nilai nullable (cooperative_price, subtotal_cooperative_price,
 * total_cooperative_amount) tetap NULL tanpa diubah ke 0.00, serta tidak pernah
 * mengarang formula Fee KOP baru di luar nilai snapshot sumber sale_items.
 */
class InvoiceFinancialCalculator
{
    public const SCALE = 2;

    public const MAX_DECIMAL = '9999999999999.99';

    /**
     * Memetakan snapshot finansial dari baris SaleItem sumber ke atribut InvoiceItem.
     *
     * Nilai cooperative_price dan subtotal_cooperative_price yang bernilai NULL
     * dipertahankan sebagai NULL (TBD-08). Nilai fee_amount dan subtotal_fee
     * disalin langsung dari sumber tanpa mengarang ulang formula Fee KOP.
     *
     * @return array{
     *     quantity: int,
     *     selling_price: string,
     *     cooperative_price: ?string,
     *     fee_amount: string,
     *     subtotal_selling_price: string,
     *     subtotal_cooperative_price: ?string,
     *     subtotal_fee: string
     * }
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     */
    public function mapSaleItemSnapshot(SaleItem $saleItem): array
    {
        $quantity = (int) $saleItem->quantity;
        if ($quantity < 1) {
            throw new InvalidArgumentException("Kuantitas SaleItem [{$saleItem->id}] tidak valid.");
        }

        $sellingPrice = $this->normalizeRequiredDecimal($saleItem->selling_price, 'selling_price');
        $cooperativePrice = $this->normalizeNullableDecimal($saleItem->cooperative_price, 'cooperative_price');
        $feeAmount = $this->normalizeRequiredDecimal($saleItem->fee_amount ?? '0.00', 'fee_amount');

        $subtotalSelling = $this->normalizeRequiredDecimal($saleItem->subtotal_selling_price, 'subtotal_selling_price');
        $subtotalCooperative = $this->normalizeNullableDecimal(
            $saleItem->subtotal_cooperative_price,
            'subtotal_cooperative_price'
        );
        $subtotalFee = $this->normalizeRequiredDecimal($saleItem->subtotal_fee ?? '0.00', 'subtotal_fee');

        return [
            'quantity'                   => $quantity,
            'selling_price'              => $sellingPrice,
            'cooperative_price'          => $cooperativePrice,
            'fee_amount'                 => $feeAmount,
            'subtotal_selling_price'     => $subtotalSelling,
            'subtotal_cooperative_price' => $subtotalCooperative,
            'subtotal_fee'               => $subtotalFee,
        ];
    }

    /**
     * Menghitung ulang total header invoice dari kumpulan baris item tagihan.
     *
     * Jika daftar item kosong atau seluruh item memiliki subtotal_cooperative_price === NULL,
     * maka total_cooperative_amount dikembalikan sebagai NULL (bukan '0.00').
     *
     * @param  iterable<int, array<string, mixed>|object>  $items
     * @return array{
     *     total_selling_amount: string,
     *     total_cooperative_amount: ?string,
     *     total_fee_amount: string
     * }
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     */
    public function calculateHeaderTotals(iterable $items): array
    {
        $totalSelling = '0.00';
        $totalCooperative = null;
        $totalFee = '0.00';

        foreach ($items as $item) {
            [$subSelling, $subCoop, $subFee] = $this->extractSubtotalValues($item);

            $subSellingStr = $this->normalizeRequiredDecimal($subSelling, 'subtotal_selling_price');
            $subCoopStr = $this->normalizeNullableDecimal($subCoop, 'subtotal_cooperative_price');
            $subFeeStr = $this->normalizeRequiredDecimal($subFee ?? '0.00', 'subtotal_fee');

            $totalSelling = bcadd($totalSelling, $subSellingStr, self::SCALE);
            $this->assertWithinMaxDecimal(
                $totalSelling,
                'Total penagihan invoice melebihi kapasitas maksimum Rp 9.999.999.999.999,99.'
            );

            if ($subCoopStr !== null) {
                $totalCooperative = bcadd($totalCooperative ?? '0.00', $subCoopStr, self::SCALE);
                $this->assertWithinMaxDecimal(
                    $totalCooperative,
                    'Total harga koperasi invoice melebihi kapasitas maksimum Rp 9.999.999.999.999,99.'
                );
            }

            $totalFee = bcadd($totalFee, $subFeeStr, self::SCALE);
            $this->assertWithinMaxDecimal(
                $totalFee,
                'Total Fee KOP invoice melebihi kapasitas maksimum Rp 9.999.999.999.999,99.'
            );
        }

        return [
            'total_selling_amount'     => $totalSelling,
            'total_cooperative_amount' => $totalCooperative,
            'total_fee_amount'         => $totalFee,
        ];
    }

    /**
     * @return array{0: mixed, 1: mixed, 2: mixed}
     */
    private function extractSubtotalValues(array|object $item): array
    {
        if (is_array($item)) {
            if (!array_key_exists('subtotal_selling_price', $item)) {
                throw new InvalidArgumentException('Item tagihan wajib memiliki subtotal_selling_price.');
            }

            return [
                $item['subtotal_selling_price'],
                $item['subtotal_cooperative_price'] ?? null,
                $item['subtotal_fee'] ?? '0.00',
            ];
        }

        if (!isset($item->subtotal_selling_price)) {
            throw new InvalidArgumentException('Item tagihan wajib memiliki properti subtotal_selling_price.');
        }

        return [
            $item->subtotal_selling_price,
            $item->subtotal_cooperative_price ?? null,
            $item->subtotal_fee ?? '0.00',
        ];
    }

    private function normalizeRequiredDecimal(mixed $value, string $fieldName): string
    {
        if ($value === null) {
            throw new InvalidArgumentException("Field {$fieldName} tidak boleh bernilai null.");
        }

        return $this->normalizeNonNegativeDecimal($value, $fieldName);
    }

    private function normalizeNullableDecimal(mixed $value, string $fieldName): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return $this->normalizeNonNegativeDecimal($value, $fieldName);
    }

    private function normalizeNonNegativeDecimal(mixed $value, string $fieldName): string
    {
        if (is_int($value)) {
            if ($value < 0) {
                throw new InvalidArgumentException("Nilai {$fieldName} tidak boleh negatif.");
            }

            $normalized = bcadd((string) $value, '0.00', self::SCALE);
            $this->assertWithinMaxDecimal(
                $normalized,
                "Nilai {$fieldName} melebihi kapasitas maksimum Rp 9.999.999.999.999,99."
            );

            return $normalized;
        }

        if (!is_string($value) || preg_match('/^-?\d+(?:\.\d{1,2})?$/', trim($value)) !== 1) {
            throw new InvalidArgumentException(
                "Nilai {$fieldName} harus berupa decimal string yang valid dengan maksimal 2 angka di belakang koma."
            );
        }

        $trimmed = trim($value);
        if (str_starts_with($trimmed, '-')) {
            throw new InvalidArgumentException("Nilai {$fieldName} tidak boleh negatif.");
        }

        $normalized = bcadd($trimmed, '0.00', self::SCALE);
        $this->assertWithinMaxDecimal(
            $normalized,
            "Nilai {$fieldName} melebihi kapasitas maksimum Rp 9.999.999.999.999,99."
        );

        return $normalized;
    }

    private function assertWithinMaxDecimal(string $amount, string $message): void
    {
        if (bccomp($amount, self::MAX_DECIMAL, self::SCALE) > 0) {
            throw new DecimalOverflowException($message);
        }
    }
}


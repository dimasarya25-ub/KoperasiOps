<?php

namespace App\Services;

use App\Exceptions\DecimalOverflowException;
use App\Exceptions\NegativeFeeNotAllowedException;
use InvalidArgumentException;

/**
 * Helper perhitungan finansial untuk domain Sales & Bon Unit Kerja BNI.
 *
 * Seluruh kalkulasi nominal menggunakan BCMath skala 2 tanpa konversi float
 * serta menegakkan batas kapasitas kolom DECIMAL(15,2) (maksimum 9999999999999.99).
 */
class SaleFinancialCalculator
{
    public const SCALE = 2;

    public const MAX_DECIMAL = '9999999999999.99';

    /**
     * Menghitung subtotal harga penagihan/penjualan (quantity * selling_price).
     *
     * @param  int|string  $quantity
     * @param  int|string  $sellingPrice
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     */
    public function calculateSellingSubtotal(mixed $quantity, mixed $sellingPrice): string
    {
        $qtyStr = $this->normalizeQuantity($quantity);
        $sellStr = $this->normalizeSellingPrice($sellingPrice);

        $subtotal = bcmul($qtyStr, $sellStr, self::SCALE);
        $this->assertWithinMaxDecimal($subtotal, 'Subtotal penjualan melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');

        return $subtotal;
    }

    /**
     * Menghitung subtotal harga acuan koperasi (quantity * cooperative_price).
     *
     * @param  int|string  $quantity
     * @param  int|string  $cooperativePrice
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     */
    public function calculateCooperativeSubtotal(mixed $quantity, mixed $cooperativePrice): string
    {
        $qtyStr = $this->normalizeQuantity($quantity);
        $coopStr = $this->normalizeCooperativePrice($cooperativePrice);

        $subtotal = bcmul($qtyStr, $coopStr, self::SCALE);
        $this->assertWithinMaxDecimal($subtotal, 'Subtotal harga koperasi melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');

        return $subtotal;
    }

    /**
     * Menghitung Fee KOP per unit (selling_price - cooperative_price).
     *
     * @param  int|string  $sellingPrice
     * @param  int|string  $cooperativePrice
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     * @throws NegativeFeeNotAllowedException
     */
    public function calculateUnitFee(mixed $sellingPrice, mixed $cooperativePrice): string
    {
        $sellStr = $this->normalizeSellingPrice($sellingPrice);
        $coopStr = $this->normalizeCooperativePrice($cooperativePrice);

        $feeUnit = bcsub($sellStr, $coopStr, self::SCALE);

        if (bccomp($feeUnit, '0.00', self::SCALE) < 0) {
            throw new NegativeFeeNotAllowedException(
                'Harga penagihan BNI tidak boleh lebih rendah dari harga koperasi (TBD-13).'
            );
        }

        $this->assertWithinMaxDecimal($feeUnit, 'Fee KOP per unit melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');

        return $feeUnit;
    }

    /**
     * Menghitung subtotal Fee KOP (quantity * unit_fee).
     *
     * @param  int|string  $quantity
     * @param  int|string  $sellingPrice
     * @param  int|string  $cooperativePrice
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     * @throws NegativeFeeNotAllowedException
     */
    public function calculateFeeSubtotal(
        mixed $quantity,
        mixed $sellingPrice,
        mixed $cooperativePrice
    ): string {
        $qtyStr = $this->normalizeQuantity($quantity);
        $feeUnit = $this->calculateUnitFee($sellingPrice, $cooperativePrice);

        $subtotalFee = bcmul($qtyStr, $feeUnit, self::SCALE);
        $this->assertWithinMaxDecimal($subtotalFee, 'Subtotal Fee KOP melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');

        return $subtotalFee;
    }

    /**
     * Menghitung seluruh komponen finansial untuk satu baris item transaksi.
     *
     * @param  int|string  $quantity
     * @param  int|string  $sellingPrice
     * @param  int|string  $cooperativePrice
     * @return array{
     *     quantity: string,
     *     selling_price: string,
     *     cooperative_price: string,
     *     fee_amount: string,
     *     subtotal_selling_price: string,
     *     subtotal_cooperative_price: string,
     *     subtotal_fee: string
     * }
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     * @throws NegativeFeeNotAllowedException
     */
    public function calculateItem(
        mixed $quantity,
        mixed $sellingPrice,
        mixed $cooperativePrice
    ): array {
        $qtyStr = $this->normalizeQuantity($quantity);
        $sellStr = $this->normalizeSellingPrice($sellingPrice);
        $coopStr = $this->normalizeCooperativePrice($cooperativePrice);

        $feeUnitStr = $this->calculateUnitFee($sellStr, $coopStr);
        $subSelling = $this->calculateSellingSubtotal($qtyStr, $sellStr);
        $subCoop = $this->calculateCooperativeSubtotal($qtyStr, $coopStr);
        $subFee = $this->calculateFeeSubtotal($qtyStr, $sellStr, $coopStr);

        return [
            'quantity'                   => $qtyStr,
            'selling_price'              => $sellStr,
            'cooperative_price'          => $coopStr,
            'fee_amount'                 => $feeUnitStr,
            'subtotal_selling_price'     => $subSelling,
            'subtotal_cooperative_price' => $subCoop,
            'subtotal_fee'               => $subFee,
        ];
    }

    /**
     * Menghitung dan mengakumulasi total header transaksi dari daftar item.
     *
     * @param  iterable<int, array<string, mixed>|object>  $items
     * @return array{
     *     items: array<int, array<string, string>>,
     *     total_selling_amount: string,
     *     total_cooperative_amount: string,
     *     total_fee_amount: string
     * }
     *
     * @throws InvalidArgumentException
     * @throws DecimalOverflowException
     * @throws NegativeFeeNotAllowedException
     */
    public function calculateHeaderTotals(iterable $items): array
    {
        $calculatedItems = [];
        $totalSelling = '0.00';
        $totalCooperative = '0.00';
        $totalFee = '0.00';

        foreach ($items as $item) {
            [$quantity, $sellingPrice, $cooperativePrice] = $this->extractItemInputs($item);

            $calculated = $this->calculateItem($quantity, $sellingPrice, $cooperativePrice);
            $calculatedItems[] = $calculated;

            $totalSelling = bcadd($totalSelling, $calculated['subtotal_selling_price'], self::SCALE);
            $totalCooperative = bcadd($totalCooperative, $calculated['subtotal_cooperative_price'], self::SCALE);
            $totalFee = bcadd($totalFee, $calculated['subtotal_fee'], self::SCALE);

            $this->assertWithinMaxDecimal($totalSelling, 'Total penjualan transaksi melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');
            $this->assertWithinMaxDecimal($totalCooperative, 'Total harga koperasi transaksi melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');
            $this->assertWithinMaxDecimal($totalFee, 'Total Fee KOP transaksi melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');
        }

        return [
            'items'                    => $calculatedItems,
            'total_selling_amount'     => $totalSelling,
            'total_cooperative_amount' => $totalCooperative,
            'total_fee_amount'         => $totalFee,
        ];
    }

    /**
     * Mengekstrak field quantity, selling_price, dan cooperative_price dari array atau object item.
     *
     * @return array{0: mixed, 1: mixed, 2: mixed}
     */
    private function extractItemInputs(array|object $item): array
    {
        if (is_array($item)) {
            if (
                !array_key_exists('quantity', $item) ||
                !array_key_exists('selling_price', $item) ||
                !array_key_exists('cooperative_price', $item)
            ) {
                throw new InvalidArgumentException('Setiap item harus memiliki field quantity, selling_price, dan cooperative_price.');
            }

            return [
                $item['quantity'],
                $item['selling_price'],
                $item['cooperative_price'],
            ];
        }

        if (!isset($item->quantity) || !isset($item->selling_price) || !isset($item->cooperative_price)) {
            throw new InvalidArgumentException('Setiap item harus memiliki properti quantity, selling_price, dan cooperative_price yang tidak bernilai null.');
        }

        return [
            $item->quantity,
            $item->selling_price,
            $item->cooperative_price,
        ];
    }

    /**
     * Memvalidasi bahwa quantity adalah bilangan bulat positif (>= 1).
     */
    private function normalizeQuantity(mixed $quantity): string
    {
        if (is_int($quantity)) {
            if ($quantity < 1) {
                throw new InvalidArgumentException('Kuantitas (quantity) harus berupa bilangan bulat positif minimal 1.');
            }

            return (string) $quantity;
        }

        if (!is_string($quantity) || preg_match('/^\d+$/', $quantity) !== 1) {
            throw new InvalidArgumentException('Kuantitas (quantity) harus berupa bilangan bulat positif.');
        }

        $trimmed = ltrim($quantity, '0');
        if ($trimmed === '') {
            throw new InvalidArgumentException('Kuantitas (quantity) harus berupa bilangan bulat positif minimal 1.');
        }

        return $trimmed;
    }

    /**
     * Memvalidasi selling_price > 0 dan dalam batas DECIMAL(15,2).
     */
    private function normalizeSellingPrice(mixed $price): string
    {
        $normalized = $this->normalizeDecimal($price, 'selling_price');

        if (bccomp($normalized, '0.00', self::SCALE) <= 0) {
            throw new InvalidArgumentException('Harga penagihan (selling_price) harus lebih besar dari nol.');
        }

        $this->assertWithinMaxDecimal($normalized, 'Harga penagihan (selling_price) melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');

        return $normalized;
    }

    /**
     * Memvalidasi cooperative_price >= 0 dan dalam batas DECIMAL(15,2).
     */
    private function normalizeCooperativePrice(mixed $price): string
    {
        $normalized = $this->normalizeDecimal($price, 'cooperative_price');

        if (bccomp($normalized, '0.00', self::SCALE) < 0) {
            throw new InvalidArgumentException('Harga koperasi (cooperative_price) tidak boleh negatif.');
        }

        $this->assertWithinMaxDecimal($normalized, 'Harga koperasi (cooperative_price) melebihi kapasitas maksimum Rp 9.999.999.999.999,99.');

        return $normalized;
    }

    /**
     * Memvalidasi format decimal string dengan maksimal 2 angka di belakang koma (tanpa float).
     */
    private function normalizeDecimal(mixed $value, string $fieldName): string
    {
        if (is_int($value)) {
            if ($value < 0) {
                throw new InvalidArgumentException("Nilai {$fieldName} tidak boleh negatif.");
            }

            return bcadd((string) $value, '0.00', self::SCALE);
        }

        if (!is_string($value) || preg_match('/^-?\d+(?:\.\d{1,2})?$/', $value) !== 1) {
            throw new InvalidArgumentException("Nilai {$fieldName} harus berupa decimal string yang valid dengan maksimal 2 angka di belakang koma.");
        }

        if (str_starts_with($value, '-')) {
            throw new InvalidArgumentException("Nilai {$fieldName} tidak boleh negatif.");
        }

        return bcadd($value, '0.00', self::SCALE);
    }

    /**
     * Memastikan nilai nominal tidak melampaui batas maksimum DECIMAL(15,2).
     *
     * @throws DecimalOverflowException
     */
    private function assertWithinMaxDecimal(string $amount, string $message): void
    {
        if (bccomp($amount, self::MAX_DECIMAL, self::SCALE) > 0) {
            throw new DecimalOverflowException($message);
        }
    }
}


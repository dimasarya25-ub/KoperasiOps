<?php

namespace Tests\Unit;

use App\Exceptions\DecimalOverflowException;
use App\Exceptions\NegativeFeeNotAllowedException;
use App\Services\SaleFinancialCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use stdClass;

class SaleFinancialCalculatorTest extends TestCase
{
    private SaleFinancialCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new SaleFinancialCalculator();
    }

    public function test_normal_selling_subtotal_calculation(): void
    {
        $subtotal = $this->calculator->calculateSellingSubtotal(6, '5000.00');

        $this->assertSame('30000.00', $subtotal);
    }

    public function test_normal_cooperative_subtotal_calculation(): void
    {
        $subtotal = $this->calculator->calculateCooperativeSubtotal(6, '2916.00');

        $this->assertSame('17496.00', $subtotal);
    }

    public function test_fee_kop_unit_and_subtotal_calculation(): void
    {
        $unitFee = $this->calculator->calculateUnitFee('5000.00', '2916.00');
        $subtotalFee = $this->calculator->calculateFeeSubtotal(6, '5000.00', '2916.00');

        $this->assertSame('2084.00', $unitFee);
        $this->assertSame('12504.00', $subtotalFee);
    }

    public function test_calculate_item_returns_exact_decimal_strings(): void
    {
        $result = $this->calculator->calculateItem(6, '5000.00', '2916.00');

        $this->assertSame([
            'quantity'                   => '6',
            'selling_price'              => '5000.00',
            'cooperative_price'          => '2916.00',
            'fee_amount'                 => '2084.00',
            'subtotal_selling_price'     => '30000.00',
            'subtotal_cooperative_price' => '17496.00',
            'subtotal_fee'               => '12504.00',
        ], $result);
    }

    public function test_header_totals_accumulation_across_multiple_items(): void
    {
        $itemObj = new stdClass();
        $itemObj->quantity = 12;
        $itemObj->selling_price = '15500.75';
        $itemObj->cooperative_price = '12250.25';

        $totals = $this->calculator->calculateHeaderTotals([
            [
                'quantity'          => 6,
                'selling_price'     => '5000.00',
                'cooperative_price' => '2916.00',
            ],
            $itemObj,
            [
                'quantity'          => 1,
                'selling_price'     => '22000.50',
                'cooperative_price' => '18650.00',
            ],
        ]);

        // Item 1: sell 30000.00, coop 17496.00, fee 12504.00
        // Item 2: sell 186009.00, coop 147003.00, fee 39006.00
        // Item 3: sell 22000.50, coop 18650.00, fee 3350.50
        $this->assertCount(3, $totals['items']);
        $this->assertSame('238009.50', $totals['total_selling_amount']);
        $this->assertSame('183149.00', $totals['total_cooperative_amount']);
        $this->assertSame('54860.50', $totals['total_fee_amount']);
    }

    public function test_quantity_one_and_large_quantity(): void
    {
        $single = $this->calculator->calculateItem(1, '1250.55', '1000.00');
        $this->assertSame('1250.55', $single['subtotal_selling_price']);
        $this->assertSame('250.55', $single['subtotal_fee']);

        $large = $this->calculator->calculateItem(1000000, '9999.99', '5000.00');
        $this->assertSame('9999990000.00', $large['subtotal_selling_price']);
        $this->assertSame('5000000000.00', $large['subtotal_cooperative_price']);
        $this->assertSame('4999990000.00', $large['subtotal_fee']);
    }

    public function test_decimal_prices_with_two_decimal_places_avoid_float_drift(): void
    {
        $result = $this->calculator->calculateItem(3, '19.99', '10.01');

        $this->assertSame('9.98', $result['fee_amount']);
        $this->assertSame('59.97', $result['subtotal_selling_price']);
        $this->assertSame('30.03', $result['subtotal_cooperative_price']);
        $this->assertSame('29.94', $result['subtotal_fee']);
    }

    public function test_zero_cooperative_price_is_allowed(): void
    {
        $result = $this->calculator->calculateItem(4, '2500.00', '0.00');

        $this->assertSame('0.00', $result['cooperative_price']);
        $this->assertSame('2500.00', $result['fee_amount']);
        $this->assertSame('10000.00', $result['subtotal_selling_price']);
        $this->assertSame('0.00', $result['subtotal_cooperative_price']);
        $this->assertSame('10000.00', $result['subtotal_fee']);
    }

    public function test_null_cooperative_price_is_rejected_in_calculate_item(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateItem(2, '1500.25', null);
    }

    public function test_null_cooperative_price_is_rejected_in_calculate_cooperative_subtotal(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateCooperativeSubtotal(2, null);
    }

    public function test_null_cooperative_price_is_rejected_in_calculate_unit_fee(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateUnitFee('1500.25', null);
    }

    public function test_null_or_missing_cooperative_price_is_rejected_in_header_totals(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateHeaderTotals([
            [
                'quantity'          => 2,
                'selling_price'     => '1500.25',
                'cooperative_price' => null,
            ],
        ]);
    }

    public function test_missing_cooperative_price_key_is_rejected_in_header_totals(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateHeaderTotals([
            [
                'quantity'      => 2,
                'selling_price' => '1500.25',
            ],
        ]);
    }

    public function test_float_quantity_is_rejected_without_silent_truncation(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(1.5, '1000.00');
    }

    public function test_float_price_is_rejected_without_float_coercion(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(1, 1000.55);
    }

    public function test_exact_maximum_decimal_15_2_boundary_is_accepted(): void
    {
        $result = $this->calculator->calculateItem(1, '9999999999999.99', '9999999999999.99');

        $this->assertSame('9999999999999.99', $result['subtotal_selling_price']);
        $this->assertSame('9999999999999.99', $result['subtotal_cooperative_price']);
        $this->assertSame('0.00', $result['subtotal_fee']);

        $totals = $this->calculator->calculateHeaderTotals([
            [
                'quantity'          => 1,
                'selling_price'     => '9999999999999.99',
                'cooperative_price' => '0.00',
            ],
        ]);

        $this->assertSame('9999999999999.99', $totals['total_selling_amount']);
        $this->assertSame('9999999999999.99', $totals['total_fee_amount']);
    }

    public function test_subtotal_exceeding_decimal_15_2_throws_overflow_exception(): void
    {
        $this->expectException(DecimalOverflowException::class);

        // 1,000,000 * 9,999,999,999.99 = 9,999,999,999,990,000.00 (> 9,999,999,999,999.99)
        $this->calculator->calculateSellingSubtotal(1000000, '9999999999.99');
    }

    public function test_cooperative_subtotal_exceeding_decimal_15_2_throws_overflow_exception(): void
    {
        $this->expectException(DecimalOverflowException::class);

        $this->calculator->calculateCooperativeSubtotal(2, '5000000000000.00');
    }

    public function test_header_total_exceeding_decimal_15_2_throws_overflow_exception(): void
    {
        $this->expectException(DecimalOverflowException::class);

        $this->calculator->calculateHeaderTotals([
            [
                'quantity'          => 1,
                'selling_price'     => '6000000000000.00',
                'cooperative_price' => '1000000000000.00',
            ],
            [
                'quantity'          => 1,
                'selling_price'     => '4000000000000.00',
                'cooperative_price' => '1000000000000.00',
            ],
        ]);
    }

    public function test_zero_quantity_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(0, '1000.00');
    }

    public function test_negative_quantity_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(-3, '1000.00');
    }

    public function test_non_integer_quantity_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal('1.5', '1000.00');
    }

    public function test_zero_selling_price_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(1, '0.00');
    }

    public function test_negative_selling_price_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(1, '-100.00');
    }

    public function test_negative_cooperative_price_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateCooperativeSubtotal(1, '-0.01');
    }

    public function test_more_than_two_decimal_places_is_rejected_without_silent_rounding(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(1, '1000.123');
    }

    public function test_non_numeric_price_string_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->calculator->calculateSellingSubtotal(1, 'abc');
    }

    public function test_unit_price_exceeding_max_decimal_throws_overflow_exception(): void
    {
        $this->expectException(DecimalOverflowException::class);

        $this->calculator->calculateSellingSubtotal(1, '10000000000000.00');
    }

    public function test_negative_fee_throws_negative_fee_not_allowed_exception_per_tbd_13(): void
    {
        $this->expectException(NegativeFeeNotAllowedException::class);

        $this->calculator->calculateItem(2, '4500.00', '5000.00');
    }
}


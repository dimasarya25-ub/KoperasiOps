<?php

namespace Tests\Unit;

use App\Exceptions\DecimalOverflowException;
use App\Models\SaleItem;
use App\Services\InvoiceFinancialCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class InvoiceFinancialCalculatorTest extends TestCase
{
    private InvoiceFinancialCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->calculator = new InvoiceFinancialCalculator();
    }

    public function test_maps_sale_item_snapshot_preserving_source_values_and_null_cooperative_price(): void
    {
        $serviceItem = new SaleItem([
            'quantity'                   => 1,
            'selling_price'              => '1021500.00',
            'cooperative_price'          => null,
            'fee_amount'                 => '0.00',
            'subtotal_selling_price'     => '1021500.00',
            'subtotal_cooperative_price' => null,
            'subtotal_fee'               => '0.00',
        ]);

        $mapped = $this->calculator->mapSaleItemSnapshot($serviceItem);

        $this->assertSame(1, $mapped['quantity']);
        $this->assertSame('1021500.00', $mapped['selling_price']);
        $this->assertNull($mapped['cooperative_price']);
        $this->assertSame('0.00', $mapped['fee_amount']);
        $this->assertSame('1021500.00', $mapped['subtotal_selling_price']);
        $this->assertNull($mapped['subtotal_cooperative_price']);
        $this->assertSame('0.00', $mapped['subtotal_fee']);
    }

    public function test_calculates_header_totals_preserving_null_when_all_items_have_null_cooperative_price(): void
    {
        $totals = $this->calculator->calculateHeaderTotals([
            [
                'subtotal_selling_price'     => '500000.25',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
            [
                'subtotal_selling_price'     => '521499.75',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
        ]);

        $this->assertSame('1021500.00', $totals['total_selling_amount']);
        $this->assertNull($totals['total_cooperative_amount']);
        $this->assertSame('0.00', $totals['total_fee_amount']);
    }

    public function test_calculates_header_totals_for_mixed_null_and_non_null_cooperative_prices_without_coercing_null(): void
    {
        $totals = $this->calculator->calculateHeaderTotals([
            [
                'subtotal_selling_price'     => '110000.00',
                'subtotal_cooperative_price' => '100000.00',
                'subtotal_fee'               => '10000.00',
            ],
            [
                'subtotal_selling_price'     => '50000.00',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
        ]);

        $this->assertSame('160000.00', $totals['total_selling_amount']);
        $this->assertSame('100000.00', $totals['total_cooperative_amount']);
        $this->assertSame('10000.00', $totals['total_fee_amount']);
    }

    public function test_empty_items_return_zero_selling_and_fee_but_null_cooperative_amount(): void
    {
        $totals = $this->calculator->calculateHeaderTotals([]);

        $this->assertSame('0.00', $totals['total_selling_amount']);
        $this->assertNull($totals['total_cooperative_amount']);
        $this->assertSame('0.00', $totals['total_fee_amount']);
    }

    public function test_rejects_float_inputs_and_decimal_overflow(): void
    {
        try {
            $this->calculator->calculateHeaderTotals([
                [
                    'subtotal_selling_price'     => 100.50,
                    'subtotal_cooperative_price' => null,
                    'subtotal_fee'               => '0.00',
                ],
            ]);
            $this->fail('Float input should be rejected.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('decimal string', $e->getMessage());
        }

        $this->expectException(DecimalOverflowException::class);
        $this->calculator->calculateHeaderTotals([
            [
                'subtotal_selling_price'     => '9999999999999.99',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
            [
                'subtotal_selling_price'     => '0.01',
                'subtotal_cooperative_price' => null,
                'subtotal_fee'               => '0.00',
            ],
        ]);
    }
}


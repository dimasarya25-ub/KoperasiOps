<?php

namespace Tests\Feature\Sales;

use App\Exceptions\DecimalOverflowException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidSaleStateException;
use App\Exceptions\NegativeFeeNotAllowedException;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleNumberSequence;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleDraftService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class SaleDraftServiceTest extends TestCase
{
    use RefreshDatabase;

    private SaleDraftService $service;
    private User $user;
    private Branch $branch;
    private WorkUnit $workUnit;
    private Product $goodsProduct;
    private Product $secondGoodsProduct;
    private Product $serviceProduct;
    private Product $inactiveProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(SaleDraftService::class);
        $this->user = User::factory()->create();

        $this->branch = Branch::create([
            'name'      => 'KCU Tulungagung',
            'code'      => 'KCU-TA',
            'is_active' => true,
        ]);

        $this->workUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Siti Aminah',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Operasional']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'PRD-TEH',
            'name'        => 'Teh Kotak 250ml',
            'type'        => 'goods',
            'min_stock'   => 10,
            'is_active'   => true,
        ]);

        $this->secondGoodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'PRD-PULPY',
            'name'        => 'Pulpy Orange',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'SRV-FC',
            'name'        => 'Jasa Fotocopy',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $this->inactiveProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'PRD-NONAKTIF',
            'name'        => 'Produk Nonaktif',
            'type'        => 'goods',
            'min_stock'   => 0,
            'is_active'   => false,
        ]);
    }

    // =========================================================================
    // A. DRAFT LIFECYCLE & D. DRAFT CONSTRAINTS
    // =========================================================================

    public function test_create_draft_allows_nullable_fields_and_does_not_allocate_sequence(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
            'notes'            => 'Draft parsial bendahara',
            // Inject protected fields to verify they are ignored
            'sale_number'      => 'BON-202611-9999',
            'status'           => 'posted',
            'billing_status'   => 'unbilled',
            'posted_at'        => '2026-11-25 10:00:00',
        ], $this->user);

        $this->assertSame('draft', $sale->status);
        $this->assertSame('bon', $sale->transaction_type);
        $this->assertNull($sale->sale_number);
        $this->assertNull($sale->posted_at);
        $this->assertNull($sale->billing_status);
        $this->assertNull($sale->branch_id);
        $this->assertNull($sale->work_unit_id);
        $this->assertNull($sale->pic_name);
        $this->assertNull($sale->transaction_at);
        $this->assertSame('2026-11-25', $sale->transaction_date->toDateString());
        $this->assertSame('0.00', $sale->total_selling_amount);
        $this->assertSame('0.00', $sale->total_cooperative_amount);
        $this->assertSame('0.00', $sale->total_fee_amount);
        $this->assertSame(0, SaleNumberSequence::count());
    }

    public function test_update_draft_updates_allowed_header_fields_and_keeps_draft_invariants(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-24',
        ], $this->user);

        $updated = $this->service->updateDraft($sale->id, [
            'transaction_date'    => '2026-11-25',
            'transaction_at'      => '2026-11-25 14:30:00',
            'physical_bon_number' => 'BON-FISIK-01',
            'branch_id'           => $this->branch->id,
            'work_unit_id'        => $this->workUnit->id,
            'pic_name'            => 'Budi Santoso',
            'notes'               => 'Diambil siang',
            'sale_number'         => 'HACK-001',
            'status'              => 'posted',
            'billing_status'      => 'billed',
        ], $this->user);

        $this->assertSame('draft', $updated->status);
        $this->assertNull($updated->sale_number);
        $this->assertNull($updated->billing_status);
        $this->assertNull($updated->posted_at);
        $this->assertSame('2026-11-25', $updated->transaction_date->toDateString());
        $this->assertSame('2026-11-25 14:30:00', $updated->transaction_at->format('Y-m-d H:i:s'));
        $this->assertSame('BON-FISIK-01', $updated->physical_bon_number);
        $this->assertSame($this->branch->id, $updated->branch_id);
        $this->assertSame($this->workUnit->id, $updated->work_unit_id);
        $this->assertSame('Budi Santoso', $updated->pic_name);
        $this->assertSame('Diambil siang', $updated->notes);
    }

    public function test_delete_empty_draft_and_draft_with_multiple_items(): void
    {
        $emptyDraft = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $this->service->deleteDraft($emptyDraft->id, $this->user);
        $this->assertDatabaseMissing('sales', ['id' => $emptyDraft->id]);

        $draftWithItems = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 2,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '2916.00',
                ],
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 10,
                    'selling_price'     => '500.00',
                    'cooperative_price' => '300.00',
                ],
            ],
        ], $this->user);

        $this->assertSame(2, $draftWithItems->items()->count());

        $this->service->deleteDraft($draftWithItems->id, $this->user);

        $this->assertDatabaseMissing('sales', ['id' => $draftWithItems->id]);
        $this->assertDatabaseMissing('sale_items', ['sale_id' => $draftWithItems->id]);
    }

    // =========================================================================
    // B. ITEM MANAGEMENT & C. FINANCIAL INTEGRITY
    // =========================================================================

    public function test_add_update_remove_items_and_recalculate_header_totals_with_bcmath_precision(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $item1 = $this->service->addItem($sale->id, [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 3,
            'selling_price'     => '19.99',
            'cooperative_price' => '10.01',
        ], $this->user);

        $this->assertSame('goods', $item1->item_type);
        $this->assertSame('19.99', $item1->selling_price);
        $this->assertSame('10.01', $item1->cooperative_price);
        $this->assertSame('9.98', $item1->fee_amount);
        $this->assertSame('59.97', $item1->subtotal_selling_price);
        $this->assertSame('30.03', $item1->subtotal_cooperative_price);
        $this->assertSame('29.94', $item1->subtotal_fee);
        $this->assertNull($item1->billing_status);
        $this->assertNull($item1->stock_mutation_id);

        $item2 = $this->service->addItem($sale->id, [
            'product_id'        => $this->serviceProduct->id,
            'quantity'          => 6,
            'selling_price'     => '5000.00',
            'cooperative_price' => '2916.00',
        ], $this->user);

        $this->assertSame('service', $item2->item_type);

        $sale->refresh();
        $this->assertSame('30059.97', $sale->total_selling_amount);
        $this->assertSame('17526.03', $sale->total_cooperative_amount);
        $this->assertSame('12533.94', $sale->total_fee_amount);

        // Update quantity & price of item1
        $updatedItem1 = $this->service->updateItem($sale->id, $item1->id, [
            'quantity'      => 5,
            'selling_price' => '25.00',
        ], $this->user);

        $this->assertSame('14.99', $updatedItem1->fee_amount);
        $this->assertSame('125.00', $updatedItem1->subtotal_selling_price);
        $this->assertSame('50.05', $updatedItem1->subtotal_cooperative_price);
        $this->assertSame('74.95', $updatedItem1->subtotal_fee);

        $sale->refresh();
        $this->assertSame('30125.00', $sale->total_selling_amount);
        $this->assertSame('17546.05', $sale->total_cooperative_amount);
        $this->assertSame('12578.95', $sale->total_fee_amount);

        // Remove item2 and verify header totals recalculate back to item1 only
        $afterRemove = $this->service->removeItem($sale->id, $item2->id, $this->user);
        $this->assertSame('125.00', $afterRemove->total_selling_amount);
        $this->assertSame('50.05', $afterRemove->total_cooperative_amount);
        $this->assertSame('74.95', $afterRemove->total_fee_amount);

        // Remove remaining item1 -> totals reset to 0.00
        $emptyAgain = $this->service->removeItem($sale->id, $item1->id, $this->user);
        $this->assertSame('0.00', $emptyAgain->total_selling_amount);
        $this->assertSame('0.00', $emptyAgain->total_cooperative_amount);
        $this->assertSame('0.00', $emptyAgain->total_fee_amount);
    }

    public function test_duplicate_product_in_same_draft_is_rejected(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $this->service->addItem($sale->id, [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 1,
            'selling_price'     => '5000.00',
            'cooperative_price' => '3000.00',
        ], $this->user);

        $this->expectException(InvalidArgumentException::class);

        $this->service->addItem($sale->id, [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 2,
            'selling_price'     => '5000.00',
            'cooperative_price' => '3000.00',
        ], $this->user);
    }

    public function test_inactive_product_is_rejected(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $this->expectException(InactiveProductException::class);

        $this->service->addItem($sale->id, [
            'product_id'        => $this->inactiveProduct->id,
            'quantity'          => 1,
            'selling_price'     => '5000.00',
            'cooperative_price' => '3000.00',
        ], $this->user);
    }

    public function test_null_cooperative_price_is_rejected_and_not_treated_as_zero(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $this->expectException(InvalidArgumentException::class);

        $this->service->addItem($sale->id, [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 2,
            'selling_price'     => '5000.00',
            'cooperative_price' => null,
        ], $this->user);
    }

    public function test_negative_fee_is_rejected_per_tbd_13(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $this->expectException(NegativeFeeNotAllowedException::class);

        $this->service->addItem($sale->id, [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 2,
            'selling_price'     => '2500.00',
            'cooperative_price' => '3000.00',
        ], $this->user);
    }

    public function test_header_total_overflow_rolls_back_item_insertion_atomically(): void
    {
        $sale = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $this->service->addItem($sale->id, [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 1,
            'selling_price'     => '6000000000000.00',
            'cooperative_price' => '1000000000000.00',
        ], $this->user);

        try {
            $this->service->addItem($sale->id, [
                'product_id'        => $this->secondGoodsProduct->id,
                'quantity'          => 1,
                'selling_price'     => '4000000000000.00',
                'cooperative_price' => '1000000000000.00',
            ], $this->user);
            $this->fail('Expected DecimalOverflowException was not thrown.');
        } catch (DecimalOverflowException) {
            // Expected overflow
        }

        // Database harus bersih dari item kedua yang gagal dan header tetap 6T
        $this->assertSame(1, $sale->items()->count());
        $sale->refresh();
        $this->assertSame('6000000000000.00', $sale->total_selling_amount);
    }

    // =========================================================================
    // E. IMMUTABILITY (POSTED & CANCELLED BON PROTECTION)
    // =========================================================================

    public function test_posted_and_cancelled_bons_cannot_be_modified_or_deleted(): void
    {
        $postedSale = Sale::create([
            'sale_number'      => 'BON-202611-0001',
            'transaction_type' => 'bon',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Budi',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25 10:00:00',
            'status'           => 'posted',
            'billing_status'   => 'unbilled',
            'created_by'       => $this->user->id,
            'posted_by'        => $this->user->id,
            'posted_at'        => now(),
        ]);

        $postedItem = SaleItem::create([
            'sale_id'                    => $postedSale->id,
            'product_id'                 => $this->goodsProduct->id,
            'unit_id'                    => $this->goodsProduct->unit_id,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->goodsProduct->name,
            'unit_name_snapshot'         => 'Pcs',
            'quantity'                   => 1,
            'selling_price'              => '5000.00',
            'cooperative_price'          => '3000.00',
            'fee_amount'                 => '2000.00',
            'subtotal_selling_price'     => '5000.00',
            'subtotal_cooperative_price' => '3000.00',
            'subtotal_fee'               => '2000.00',
            'billing_status'             => 'unbilled',
        ]);

        $cancelledSale = Sale::create([
            'sale_number'         => 'BON-202611-0002',
            'transaction_type'    => 'bon',
            'branch_id'           => $this->branch->id,
            'work_unit_id'        => $this->workUnit->id,
            'pic_name'            => 'Budi',
            'transaction_date'    => '2026-11-25',
            'transaction_at'      => '2026-11-25 11:00:00',
            'status'              => 'cancelled',
            'billing_status'      => 'unbilled',
            'created_by'          => $this->user->id,
            'posted_by'           => $this->user->id,
            'posted_at'           => now(),
            'cancelled_by'        => $this->user->id,
            'cancelled_at'        => now(),
            'cancellation_reason' => 'Salah input',
        ]);

        foreach ([$postedSale, $cancelledSale] as $immutableSale) {
            try {
                $this->service->updateDraft($immutableSale->id, ['notes' => 'Ubah'], $this->user);
                $this->fail('updateDraft must reject non-draft sale.');
            } catch (InvalidSaleStateException) {
            }

            try {
                $this->service->addItem($immutableSale->id, [
                    'product_id'        => $this->secondGoodsProduct->id,
                    'quantity'          => 1,
                    'selling_price'     => '1000.00',
                    'cooperative_price' => '500.00',
                ], $this->user);
                $this->fail('addItem must reject non-draft sale.');
            } catch (InvalidSaleStateException) {
            }

            try {
                $this->service->deleteDraft($immutableSale->id, $this->user);
                $this->fail('deleteDraft must reject non-draft sale.');
            } catch (InvalidSaleStateException) {
            }
        }

        try {
            $this->service->updateItem($postedSale->id, $postedItem->id, ['quantity' => 99], $this->user);
            $this->fail('updateItem must reject posted sale.');
        } catch (InvalidSaleStateException) {
        }

        try {
            $this->service->removeItem($postedSale->id, $postedItem->id, $this->user);
            $this->fail('removeItem must reject posted sale.');
        } catch (InvalidSaleStateException) {
        }

        $this->assertDatabaseHas('sales', ['id' => $postedSale->id, 'status' => 'posted']);
        $this->assertDatabaseHas('sales', ['id' => $cancelledSale->id, 'status' => 'cancelled']);
    }

    // =========================================================================
    // F. OWNERSHIP & INTEGRITY
    // =========================================================================

    public function test_item_cannot_be_updated_or_removed_through_wrong_sale_id(): void
    {
        $draftA = $this->service->createDraft(['transaction_date' => '2026-11-25'], $this->user);
        $draftB = $this->service->createDraft(['transaction_date' => '2026-11-25'], $this->user);

        $itemOfA = $this->service->addItem($draftA->id, [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 2,
            'selling_price'     => '5000.00',
            'cooperative_price' => '3000.00',
        ], $this->user);

        try {
            $this->service->updateItem($draftB->id, $itemOfA->id, ['quantity' => 10], $this->user);
            $this->fail('updateItem must not allow modifying item of another sale.');
        } catch (ModelNotFoundException) {
        }

        try {
            $this->service->removeItem($draftB->id, $itemOfA->id, $this->user);
            $this->fail('removeItem must not allow deleting item of another sale.');
        } catch (ModelNotFoundException) {
        }

        $itemOfA->refresh();
        $this->assertSame(2, $itemOfA->quantity);
    }

    // =========================================================================
    // G. HARDENING M4.2.7 (STRICT DATE/TIME, DIRECT DRAFT GUARD, INVALID ITEMS)
    // =========================================================================

    public function test_strict_transaction_at_accepts_explicit_formats_and_null_while_rejecting_ambiguous_inputs(): void
    {
        // 1. HTML datetime-local (YYYY-MM-DDTHH:MM dan dengan detik) diterima
        $draftLocal = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T14:30',
        ], $this->user);
        $this->assertSame('2026-11-25 14:30:00', $draftLocal->transaction_at->format('Y-m-d H:i:s'));

        $updatedLocalSec = $this->service->updateDraft($draftLocal->id, [
            'transaction_at' => '2026-11-25T16:45:12',
        ], $this->user);
        $this->assertSame('2026-11-25 16:45:12', $updatedLocalSec->transaction_at->format('Y-m-d H:i:s'));

        // Nullable tetap diizinkan ketika diberikan null secara eksplisit
        $cleared = $this->service->updateDraft($draftLocal->id, [
            'transaction_at' => null,
        ], $this->user);
        $this->assertNull($cleared->transaction_at);

        // 2. Format invalid/relatif/date-only/kosong harus ditolak baik di createDraft maupun updateDraft
        $invalidDateTimes = [
            '2026-11-25',
            '',
            '   ',
            'today',
            'tomorrow',
            'yesterday',
            'now',
            '2026-02-30 10:00:00',
            '2026-11-25 25:00:00',
            '25-11-2026 10:00:00',
            '2026-11-25T10:00:00Z',
            '2026-11-25T10:00:00+07:00',
        ];

        foreach ($invalidDateTimes as $badDateTime) {
            try {
                $this->service->createDraft([
                    'transaction_date' => '2026-11-25',
                    'transaction_at'   => $badDateTime,
                ], $this->user);
                $this->fail("createDraft must reject transaction_at='{$badDateTime}'.");
            } catch (InvalidArgumentException) {
            }

            try {
                $this->service->updateDraft($draftLocal->id, [
                    'transaction_at' => $badDateTime,
                ], $this->user);
                $this->fail("updateDraft must reject transaction_at='{$badDateTime}'.");
            } catch (InvalidArgumentException) {
            }
        }

        // 3. transaction_date juga menolak format relatif atau kalender tidak valid
        foreach (['today', 'tomorrow', 'yesterday', '2026-02-30', '25-11-2026', '2026-11-25 10:00:00', ''] as $badDate) {
            try {
                $this->service->createDraft([
                    'transaction_date' => $badDate,
                ], $this->user);
                $this->fail("createDraft must reject transaction_date='{$badDate}'.");
            } catch (InvalidArgumentException) {
            }
        }
    }

    public function test_direct_transaction_draft_is_rejected_across_all_draft_operations(): void
    {
        $directSale = Sale::create([
            'transaction_type' => 'direct',
            'transaction_date' => '2026-11-25',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        $directItem = SaleItem::create([
            'sale_id'                    => $directSale->id,
            'product_id'                 => $this->goodsProduct->id,
            'unit_id'                    => $this->goodsProduct->unit_id,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->goodsProduct->name,
            'unit_name_snapshot'         => 'Pcs',
            'quantity'                   => 1,
            'selling_price'              => '5000.00',
            'cooperative_price'          => '3000.00',
            'fee_amount'                 => '2000.00',
            'subtotal_selling_price'     => '5000.00',
            'subtotal_cooperative_price' => '3000.00',
            'subtotal_fee'               => '2000.00',
        ]);

        try {
            $this->service->updateDraft($directSale->id, ['notes' => 'Direct edit'], $this->user);
            $this->fail('updateDraft must reject direct transaction.');
        } catch (InvalidSaleStateException) {
        }

        try {
            $this->service->addItem($directSale->id, [
                'product_id'        => $this->secondGoodsProduct->id,
                'quantity'          => 1,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ], $this->user);
            $this->fail('addItem must reject direct transaction.');
        } catch (InvalidSaleStateException) {
        }

        try {
            $this->service->updateItem($directSale->id, $directItem->id, ['quantity' => 3], $this->user);
            $this->fail('updateItem must reject direct transaction.');
        } catch (InvalidSaleStateException) {
        }

        try {
            $this->service->removeItem($directSale->id, $directItem->id, $this->user);
            $this->fail('removeItem must reject direct transaction.');
        } catch (InvalidSaleStateException) {
        }

        try {
            $this->service->deleteDraft($directSale->id, $this->user);
            $this->fail('deleteDraft must reject direct transaction.');
        } catch (InvalidSaleStateException) {
        }

        $this->assertDatabaseHas('sales', ['id' => $directSale->id, 'transaction_type' => 'direct', 'status' => 'draft']);
        $this->assertDatabaseHas('sale_items', ['id' => $directItem->id, 'quantity' => 1]);
    }

    public function test_create_draft_rejects_non_array_items_payload_while_allowing_omitted_or_empty_array(): void
    {
        $omitted = $this->service->createDraft(['transaction_date' => '2026-11-25'], $this->user);
        $this->assertSame(0, $omitted->items()->count());

        $emptyArray = $this->service->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [],
        ], $this->user);
        $this->assertSame(0, $emptyArray->items()->count());

        foreach (['bukan-array', 123, true, false, null] as $invalidItems) {
            try {
                $this->service->createDraft([
                    'transaction_date' => '2026-11-25',
                    'items'            => $invalidItems,
                ], $this->user);
                $this->fail('createDraft must reject non-array items payload.');
            } catch (InvalidArgumentException) {
            }
        }
    }
}


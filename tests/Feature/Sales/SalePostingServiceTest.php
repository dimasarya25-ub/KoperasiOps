<?php

namespace Tests\Feature\Sales;

use App\Exceptions\DecimalOverflowException;
use App\Exceptions\EmptySaleException;
use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidProductTypeException;
use App\Exceptions\InvalidSaleStateException;
use App\Exceptions\InvalidWorkUnitBranchException;
use App\Exceptions\NegativeFeeNotAllowedException;
use App\Exceptions\StockInsufficientException;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleNumberSequence;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleDraftService;
use App\Services\SalePostingService;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class SalePostingServiceTest extends TestCase
{
    use RefreshDatabase;

    private SaleDraftService $draftService;
    private SalePostingService $postingService;
    private StockMutationService $stockMutationService;
    private StockService $stockService;
    private User $user;
    private Branch $branch;
    private Branch $otherBranch;
    private WorkUnit $workUnit;
    private WorkUnit $inactiveWorkUnit;
    private WorkUnit $otherBranchWorkUnit;
    private Unit $unit;
    private Unit $boxUnit;
    private Product $goodsA;
    private Product $goodsB;
    private Product $serviceProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->draftService = app(SaleDraftService::class);
        $this->postingService = app(SalePostingService::class);
        $this->stockMutationService = app(StockMutationService::class);
        $this->stockService = app(StockService::class);
        $this->user = User::factory()->create();

        $this->branch = Branch::create([
            'name'      => 'KCU Tulungagung',
            'code'      => 'KCU-TA',
            'is_active' => true,
        ]);

        $this->otherBranch = Branch::create([
            'name'      => 'KCP Ngunut',
            'code'      => 'KCP-NGN',
            'is_active' => true,
        ]);

        $this->workUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Siti Aminah',
            'is_active' => true,
        ]);

        $this->inactiveWorkUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'Unit Nonaktif',
            'code'      => 'FL-OFF',
            'pic_name'  => 'Nonaktif',
            'is_active' => false,
        ]);

        $this->otherBranchWorkUnit = WorkUnit::create([
            'branch_id' => $this->otherBranch->id,
            'name'      => 'PMC Ngunut',
            'code'      => 'PMC-NGN',
            'pic_name'  => 'Rahmat',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'Operasional']);
        $this->unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $this->boxUnit = Unit::create(['name' => 'Dos', 'symbol' => 'dos']);

        $this->goodsA = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-TEH',
            'name'        => 'Teh Kotak 250ml',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->goodsB = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-AQUA',
            'name'        => 'Aqua Galon',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'SRV-FC',
            'name'        => 'Jasa Fotocopy',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        // Seed stok awal goodsA = 20, goodsB = 10 pada 2026-11-01 08:00:00
        $this->seedInitialStock($this->goodsA, 20, '2026-11-01 08:00:00');
        $this->seedInitialStock($this->goodsB, 10, '2026-11-01 08:00:00');
    }

    private function seedInitialStock(Product $product, int $qty, string $transactionAt): void
    {
        $this->stockMutationService->postSingleMutation([
            'product_id'       => $product->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => $qty,
            'reference_number' => "INIT-{$product->id}",
            'transaction_at'   => $transactionAt,
            'notes'            => 'Saldo awal pengujian',
        ], $this->user);
    }

    // =========================================================================
    // A. SUCCESSFUL POSTING
    // =========================================================================

    public function test_posting_goods_bon_succeeds_allocates_number_and_creates_sale_out_mutation(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date'    => '2026-11-25',
            'physical_bon_number' => 'BON-FISIK-101',
            'items'               => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => 6,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '2916.00',
                ],
            ],
        ], $this->user);

        $posted = $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => '  Budi Santoso  ',
            'transaction_at' => '2026-11-25 14:15:00',
        ], $this->user);

        $this->assertSame('posted', $posted->status);
        $this->assertSame('BON-202611-0001', $posted->sale_number);
        $this->assertSame('unbilled', $posted->billing_status);
        $this->assertSame('Budi Santoso', $posted->pic_name);
        $this->assertSame($this->user->id, $posted->posted_by);
        $this->assertNotNull($posted->posted_at);
        $this->assertSame('30000.00', $posted->total_selling_amount);
        $this->assertSame('17496.00', $posted->total_cooperative_amount);
        $this->assertSame('12504.00', $posted->total_fee_amount);

        $item = $posted->items->first();
        $this->assertSame('unbilled', $item->billing_status);
        $this->assertNotNull($item->stock_mutation_id);

        $mutation = StockMutation::findOrFail($item->stock_mutation_id);
        $this->assertSame('sale', $mutation->mutation_type);
        $this->assertSame('out', $mutation->direction);
        $this->assertSame('posted', $mutation->status);
        $this->assertSame(6, $mutation->quantity);
        $this->assertSame('BON-202611-0001', $mutation->reference_number);
        $this->assertSame('2026-11-25 14:15:00', $mutation->transaction_at->format('Y-m-d H:i:s'));

        $this->assertSame(14, $this->stockService->getCurrentStock($this->goodsA->id));
    }

    public function test_posting_service_bon_succeeds_without_stock_mutation(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-10-15',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Siti Aminah',
            'transaction_at'   => '2026-10-15 09:30:00',
            'items'            => [
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 100,
                    'selling_price'     => '500.00',
                    'cooperative_price' => '350.00',
                ],
            ],
        ], $this->user);

        $posted = $this->postingService->postSale($draft->id, [], $this->user);

        $this->assertSame('posted', $posted->status);
        $this->assertSame('BON-202610-0001', $posted->sale_number);
        $this->assertSame('unbilled', $posted->billing_status);
        $this->assertSame('50000.00', $posted->total_selling_amount);
        $this->assertSame('35000.00', $posted->total_cooperative_amount);
        $this->assertSame('15000.00', $posted->total_fee_amount);

        $item = $posted->items->first();
        $this->assertSame('service', $item->item_type);
        $this->assertSame('unbilled', $item->billing_status);
        $this->assertNull($item->stock_mutation_id);
        $this->assertSame(0, StockMutation::where('product_id', $this->serviceProduct->id)->count());
    }

    public function test_posting_mixed_goods_and_service_bon_handles_each_type_correctly(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => 5,
                    'selling_price'     => '4000.00',
                    'cooperative_price' => '3000.00',
                ],
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 10,
                    'selling_price'     => '500.00',
                    'cooperative_price' => '300.00',
                ],
            ],
        ], $this->user);

        $posted = $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Andi',
            'transaction_at' => '2026-11-25 11:00:00',
        ], $this->user);

        $this->assertSame('posted', $posted->status);
        $this->assertSame('25000.00', $posted->total_selling_amount);
        $this->assertSame('18000.00', $posted->total_cooperative_amount);
        $this->assertSame('7000.00', $posted->total_fee_amount);

        $goodsItem = $posted->items->firstWhere('product_id', $this->goodsA->id);
        $serviceItem = $posted->items->firstWhere('product_id', $this->serviceProduct->id);

        $this->assertNotNull($goodsItem->stock_mutation_id);
        $this->assertNull($serviceItem->stock_mutation_id);
        $this->assertSame('unbilled', $goodsItem->billing_status);
        $this->assertSame('unbilled', $serviceItem->billing_status);
        $this->assertSame(15, $this->stockService->getCurrentStock($this->goodsA->id));
    }

    // =========================================================================
    // B. VALIDATION (CONDITIONAL BON, TBD-15 TIMESTAMP, SCOPE)
    // =========================================================================

    public function test_inactive_branch_is_rejected(): void
    {
        $inactiveBranch = Branch::create([
            'name'      => 'Cabang Tutup',
            'code'      => 'BR-OFF',
            'is_active' => false,
        ]);

        $draft = $this->createValidDraft();

        $this->expectException(InvalidArgumentException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $inactiveBranch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_inactive_work_unit_is_rejected(): void
    {
        $draft = $this->createValidDraft();

        $this->expectException(InvalidArgumentException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->inactiveWorkUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_work_unit_not_belonging_to_branch_is_rejected(): void
    {
        $draft = $this->createValidDraft();

        $this->expectException(InvalidWorkUnitBranchException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->otherBranchWorkUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_empty_or_whitespace_pic_name_is_rejected(): void
    {
        $draft = $this->createValidDraft();

        $this->expectException(InvalidArgumentException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => "   \t\n  ",
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_null_transaction_at_is_rejected_without_now_fallback_per_tbd_15(): void
    {
        $draft = $this->createValidDraft();

        $this->expectException(InvalidArgumentException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => null,
        ], $this->user);
    }

    public function test_date_only_transaction_at_is_rejected_without_midnight_default_per_tbd_15(): void
    {
        $draft = $this->createValidDraft();

        $this->expectException(InvalidArgumentException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25',
        ], $this->user);
    }

    public function test_mismatched_transaction_at_and_transaction_date_is_rejected(): void
    {
        $draft = $this->createValidDraft();

        $this->expectException(InvalidArgumentException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-26 10:00:00',
        ], $this->user);
    }

    public function test_empty_sale_cannot_be_posted(): void
    {
        $emptyDraft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->user);

        $this->expectException(EmptySaleException::class);

        $this->postingService->postSale($emptyDraft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_inactive_product_at_posting_time_is_rejected(): void
    {
        $draft = $this->createValidDraft();

        // Nonaktifkan produk setelah draft dibuat
        $this->goodsA->update(['is_active' => false]);

        $this->expectException(InactiveProductException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_inconsistent_product_type_between_draft_and_master_is_rejected(): void
    {
        $draft = $this->createValidDraft();

        // Ubah tipe produk pada master setelah draft dibuat
        $this->goodsA->update(['type' => 'service']);

        $this->expectException(InvalidProductTypeException::class);

        $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_direct_transaction_type_is_rejected_outside_phase_4_scope(): void
    {
        $directSale = Sale::create([
            'transaction_type' => 'direct',
            'transaction_date' => '2026-11-25',
            'status'           => 'draft',
            'created_by'       => $this->user->id,
        ]);

        $this->expectException(InvalidSaleStateException::class);

        $this->postingService->postSale($directSale->id, [
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    // =========================================================================
    // C. STOCK INTEGRITY & D. SEQUENCE ATOMICITY & G. DATABASE TRANSACTION
    // =========================================================================

    public function test_insufficient_stock_on_second_item_rolls_back_first_mutation_and_sequence_atomically(): void
    {
        // Seed sequence ke 5 terlebih dahulu agar kita bisa memverifikasi rollback ke 5 (bukan 0)
        SaleNumberSequence::create([
            'transaction_type' => 'bon',
            'period'           => '202611',
            'current_sequence' => 5,
        ]);

        // goodsA punya stok 20 (order 5 -> cukup), goodsB punya stok 10 (order 15 -> kurang!)
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => 5,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
                [
                    'product_id'        => $this->goodsB->id,
                    'quantity'          => 15,
                    'selling_price'     => '22000.00',
                    'cooperative_price' => '18650.00',
                ],
            ],
        ], $this->user);

        $initialMutationCount = StockMutation::count();

        try {
            $this->postingService->postSale($draft->id, [
                'branch_id'      => $this->branch->id,
                'work_unit_id'   => $this->workUnit->id,
                'pic_name'       => 'Budi',
                'transaction_at' => '2026-11-25 14:00:00',
            ], $this->user);
            $this->fail('Expected StockInsufficientException was not thrown.');
        } catch (StockInsufficientException) {
            // Expected rollback
        }

        // 1. Seluruh stock mutation harus ter-rollback
        $this->assertSame($initialMutationCount, StockMutation::count());
        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsA->id));
        $this->assertSame(10, $this->stockService->getCurrentStock($this->goodsB->id));

        // 2. Sequence number harus ter-rollback ke 5
        $this->assertSame(
            5,
            SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202611')->value('current_sequence')
        );

        // 3. Sale dan SaleItems harus tetap draft tanpa sale_number / billing_status / stock_mutation_id
        $draft->refresh();
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->sale_number);
        $this->assertNull($draft->billing_status);
        $this->assertNull($draft->posted_at);

        foreach ($draft->items as $item) {
            $this->assertNull($item->billing_status);
            $this->assertNull($item->stock_mutation_id);
        }
    }

    public function test_exception_after_partial_stock_mutation_rolls_back_entire_transaction(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => 4,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
                [
                    'product_id'        => $this->goodsB->id,
                    'quantity'          => 3,
                    'selling_price'     => '22000.00',
                    'cooperative_price' => '18650.00',
                ],
            ],
        ], $this->user);

        // Tambahkan mock StockMutationService yang sukses pada item #1 lalu melempar error pada item #2
        $realMutationService = app(StockMutationService::class);
        $failingMutationService = new class($this->stockService, $realMutationService) extends StockMutationService {
            private int $callCount = 0;

            public function __construct(
                StockService $stockService,
                private StockMutationService $delegate
            ) {
                parent::__construct($stockService);
            }

            public function postSingleMutation(array $payload, User $user, ?int $draftId = null): StockMutation
            {
                $this->callCount++;
                if ($this->callCount === 2) {
                    throw new RuntimeException('Simulasi kegagalan setelah mutasi pertama.');
                }

                return $this->delegate->postSingleMutation($payload, $user, $draftId);
            }
        };

        $postingWithFault = new SalePostingService(
            app(\App\Services\SaleNumberService::class),
            app(\App\Services\SaleFinancialCalculator::class),
            $failingMutationService
        );

        $initialMutationCount = StockMutation::count();

        try {
            $postingWithFault->postSale($draft->id, [
                'branch_id'      => $this->branch->id,
                'work_unit_id'   => $this->workUnit->id,
                'pic_name'       => 'Budi',
                'transaction_at' => '2026-11-25 14:00:00',
            ], $this->user);
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan setelah mutasi pertama.', $e->getMessage());
        }

        $this->assertSame($initialMutationCount, StockMutation::count());
        $this->assertSame(0, SaleNumberSequence::count());
        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsA->id));

        $draft->refresh();
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->sale_number);
    }

    public function test_multiple_sequential_postings_produce_unique_incremental_bon_numbers(): void
    {
        $draft1 = $this->createValidDraft(2);
        $draft2 = $this->createValidDraft(3);

        $posted1 = $this->postingService->postSale($draft1->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);

        $posted2 = $this->postingService->postSale($draft2->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Siti',
            'transaction_at' => '2026-11-25 11:00:00',
        ], $this->user);

        $this->assertSame('BON-202611-0001', $posted1->sale_number);
        $this->assertSame('BON-202611-0002', $posted2->sale_number);
        $this->assertSame(15, $this->stockService->getCurrentStock($this->goodsA->id));
    }

    // =========================================================================
    // E. SNAPSHOT INTEGRITY & F. STATE INTEGRITY
    // =========================================================================

    public function test_final_snapshot_updates_master_names_while_preserving_draft_prices(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => 2,
                    'selling_price'     => '5500.00',
                    'cooperative_price' => '3200.00',
                ],
            ],
        ], $this->user);

        // Ubah nama & kode master produk setelah draft dibuat
        $this->goodsA->update([
            'name' => 'Teh Kotak 250ml Edisi Baru',
            'code' => 'PRD-TEH-V2',
        ]);

        $posted = $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 15:00:00',
        ], $this->user);

        $item = $posted->items->first();
        $this->assertSame('Teh Kotak 250ml Edisi Baru', $item->item_name_snapshot);
        $this->assertSame('PRD-TEH-V2', $item->item_code_snapshot);
        $this->assertSame('Pcs', $item->unit_name_snapshot);
        // Harga draft tetap dipertahankan
        $this->assertSame('5500.00', $item->selling_price);
        $this->assertSame('3200.00', $item->cooperative_price);
        $this->assertSame('2300.00', $item->fee_amount);
        $this->assertSame('11000.00', $item->subtotal_selling_price);

        // Ubah master produk lagi SETELAH posting -> snapshot posted tidak ikut berubah
        $this->goodsA->update(['name' => 'Teh Kotak V3']);
        $item->refresh();
        $this->assertSame('Teh Kotak 250ml Edisi Baru', $item->item_name_snapshot);
    }

    public function test_posting_rejects_corrupted_draft_item_with_overflow_or_negative_fee_or_null_coop_price(): void
    {
        $draftOverflow = $this->createValidDraft(1);
        SaleItem::where('sale_id', $draftOverflow->id)->update([
            'quantity'      => 2,
            'selling_price' => '5000000000000.00',
        ]);

        try {
            $this->postingService->postSale($draftOverflow->id, [
                'branch_id'      => $this->branch->id,
                'work_unit_id'   => $this->workUnit->id,
                'pic_name'       => 'Budi',
                'transaction_at' => '2026-11-25 10:00:00',
            ], $this->user);
            $this->fail('Expected DecimalOverflowException was not thrown.');
        } catch (DecimalOverflowException) {
        }

        $draftNegFee = $this->createValidDraft(1);
        SaleItem::where('sale_id', $draftNegFee->id)->update([
            'selling_price'     => '2000.00',
            'cooperative_price' => '3000.00',
        ]);

        try {
            $this->postingService->postSale($draftNegFee->id, [
                'branch_id'      => $this->branch->id,
                'work_unit_id'   => $this->workUnit->id,
                'pic_name'       => 'Budi',
                'transaction_at' => '2026-11-25 10:00:00',
            ], $this->user);
            $this->fail('Expected NegativeFeeNotAllowedException was not thrown.');
        } catch (NegativeFeeNotAllowedException) {
        }

        $draftNullCoop = $this->createValidDraft(1);
        SaleItem::where('sale_id', $draftNullCoop->id)->update([
            'cooperative_price' => null,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->postingService->postSale($draftNullCoop->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);
    }

    public function test_posted_bon_cannot_be_posted_again_or_modified_by_draft_service(): void
    {
        $draft = $this->createValidDraft(2);

        $posted = $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->user);

        try {
            $this->postingService->postSale($posted->id, [
                'branch_id'      => $this->branch->id,
                'work_unit_id'   => $this->workUnit->id,
                'pic_name'       => 'Budi',
                'transaction_at' => '2026-11-25 10:00:00',
            ], $this->user);
            $this->fail('Posted bon must not be posted again.');
        } catch (InvalidSaleStateException) {
        }

        $this->expectException(InvalidSaleStateException::class);
        $this->draftService->updateDraft($posted->id, ['notes' => 'Modifikasi ilegal'], $this->user);
    }

    public function test_strict_datetime_parsing_accepts_datetime_local_and_rejects_relative_or_ambiguous_formats(): void
    {
        // HTML datetime-local (YYYY-MM-DDTHH:MM) diterima saat posting dan di-normalize detik ke :00
        $draft = $this->createValidDraft(2);
        $posted = $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Budi',
            'transaction_at' => '2026-11-25T13:45',
        ], $this->user);

        $this->assertSame('posted', $posted->status);
        $this->assertSame('2026-11-25 13:45:00', $posted->transaction_at->format('Y-m-d H:i:s'));

        // Berbagai format invalid/relatif/date-only/ambigu wajib ditolak tanpa fallback
        $draftForReject = $this->createValidDraft(1);
        $invalidDateTimes = [
            '2026-11-25',
            '',
            '   ',
            'today',
            'tomorrow',
            'yesterday',
            'now',
            '2026-02-30 10:00:00',
            '2026-11-25T25:10',
            '25-11-2026 10:00:00',
            '2026-11-25T10:00:00+07:00',
        ];

        foreach ($invalidDateTimes as $badDateTime) {
            try {
                $this->postingService->postSale($draftForReject->id, [
                    'branch_id'      => $this->branch->id,
                    'work_unit_id'   => $this->workUnit->id,
                    'pic_name'       => 'Budi',
                    'transaction_at' => $badDateTime,
                ], $this->user);
                $this->fail("postSale must reject transaction_at='{$badDateTime}'.");
            } catch (InvalidArgumentException) {
            }
        }

        // transaction_date juga harus strictly YYYY-MM-DD
        foreach (['today', 'tomorrow', '2026-02-30', '25-11-2026'] as $badDate) {
            try {
                $this->postingService->postSale($draftForReject->id, [
                    'branch_id'        => $this->branch->id,
                    'work_unit_id'     => $this->workUnit->id,
                    'pic_name'         => 'Budi',
                    'transaction_date' => $badDate,
                    'transaction_at'   => '2026-11-25 10:00:00',
                ], $this->user);
                $this->fail("postSale must reject transaction_date='{$badDate}'.");
            } catch (InvalidArgumentException) {
            }
        }

        $this->assertSame('draft', $draftForReject->fresh()->status);
    }

    private function createValidDraft(int $qty = 2): Sale
    {
        return $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => $qty,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
            ],
        ], $this->user);
    }
}


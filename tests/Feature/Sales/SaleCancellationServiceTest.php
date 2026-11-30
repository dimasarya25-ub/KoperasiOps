<?php

namespace Tests\Feature\Sales;

use App\Exceptions\CannotCancelBilledSaleException;
use App\Exceptions\CannotReverseReversalException;
use App\Exceptions\EmptySaleException;
use App\Exceptions\InvalidMutationStateException;
use App\Exceptions\InvalidSaleStateException;
use App\Exceptions\StockInsufficientException;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleCancellationService;
use App\Services\SaleDraftService;
use App\Services\SalePostingService;
use App\Services\StockMutationService;
use App\Services\StockService;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class SaleCancellationServiceTest extends TestCase
{
    use RefreshDatabase;

    private SaleDraftService $draftService;
    private SalePostingService $postingService;
    private SaleCancellationService $cancellationService;
    private StockMutationService $stockMutationService;
    private StockService $stockService;
    private User $creator;
    private User $canceller;
    private Branch $branch;
    private WorkUnit $workUnit;
    private Product $goodsA;
    private Product $goodsB;
    private Product $serviceProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->draftService = app(SaleDraftService::class);
        $this->postingService = app(SalePostingService::class);
        $this->cancellationService = app(SaleCancellationService::class);
        $this->stockMutationService = app(StockMutationService::class);
        $this->stockService = app(StockService::class);

        $this->creator = User::factory()->create();
        $this->canceller = User::factory()->create();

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

        $this->goodsA = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'PRD-TEH',
            'name'        => 'Teh Kotak 250ml',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->goodsB = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'PRD-AQUA',
            'name'        => 'Aqua Galon',
            'type'        => 'goods',
            'min_stock'   => 2,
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

        // Saldo awal historis: goodsA = 30, goodsB = 20
        $this->stockMutationService->postSingleMutation([
            'product_id'       => $this->goodsA->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 30,
            'reference_number' => 'INIT-A',
            'transaction_at'   => now()->subDays(5),
            'notes'            => 'Saldo awal goodsA',
        ], $this->creator);

        $this->stockMutationService->postSingleMutation([
            'product_id'       => $this->goodsB->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 20,
            'reference_number' => 'INIT-B',
            'transaction_at'   => now()->subDays(5),
            'notes'            => 'Saldo awal goodsB',
        ], $this->creator);
    }

    // =========================================================================
    // A. SUCCESSFUL CANCELLATION & E. STOCK REVERSAL
    // =========================================================================

    public function test_cancelling_single_goods_bon_reverses_stock_and_preserves_sale_number(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 8,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);

        $this->assertSame(22, $this->stockService->getCurrentStock($this->goodsA->id));

        $originalSaleNumber = $posted->sale_number;
        $originalMutationId = $posted->items->first()->stock_mutation_id;

        $cancelled = $this->cancellationService->cancelSale(
            $posted->id,
            '  Unit pemohon membatalkan permintaan karena salah jumlah  ',
            $this->canceller
        );

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame($originalSaleNumber, $cancelled->sale_number);
        $this->assertSame($this->canceller->id, $cancelled->cancelled_by);
        $this->assertNotNull($cancelled->cancelled_at);
        $this->assertSame('Unit pemohon membatalkan permintaan karena salah jumlah', $cancelled->cancellation_reason);

        // Billing status & financial totals tidak berubah menjadi status baru / billed
        $this->assertSame('unbilled', $cancelled->billing_status);
        $this->assertSame('40000.00', $cancelled->total_selling_amount);
        $this->assertSame('24000.00', $cancelled->total_cooperative_amount);
        $this->assertSame('16000.00', $cancelled->total_fee_amount);

        // Item tetap mempertahankan billing_status & referensi mutasi asli
        $item = $cancelled->items->first();
        $this->assertSame('unbilled', $item->billing_status);
        $this->assertSame($originalMutationId, $item->stock_mutation_id);

        // Original mutation menjadi 'reversed' dan contra-entry terbentuk via StockMutationService
        $originalMutation = StockMutation::findOrFail($originalMutationId);
        $this->assertSame('reversed', $originalMutation->status);

        $contra = $originalMutation->reversal;
        $this->assertNotNull($contra);
        $this->assertSame('reversal', $contra->mutation_type);
        $this->assertSame('in', $contra->direction);
        $this->assertSame('posted', $contra->status);
        $this->assertSame(8, $contra->quantity);
        $this->assertSame($originalMutation->id, $contra->reversal_of_id);
        $this->assertNull($contra->batch_uuid);
        $this->assertSame($originalSaleNumber, $contra->reference_number);
        $this->assertStringContainsString($originalSaleNumber, $contra->reason);
        $this->assertStringContainsString('Unit pemohon membatalkan permintaan karena salah jumlah', $contra->reason);

        // Saldo stok kembali utuh = 30
        $this->assertSame(30, $this->stockService->getCurrentStock($this->goodsA->id));
    }

    public function test_cancelling_multi_goods_bon_reverses_every_original_mutation(): void
    {
        // Masukkan goodsB lebih dulu dari goodsA pada draft untuk menguji pengurutan lock ASC
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsB->id,
                'quantity'          => 6,
                'selling_price'     => '22000.00',
                'cooperative_price' => '18000.00',
            ],
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 10,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);

        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsA->id));
        $this->assertSame(14, $this->stockService->getCurrentStock($this->goodsB->id));

        $cancelled = $this->cancellationService->cancelSale(
            $posted->id,
            'Koreksi seluruh Bon multi-item',
            $this->canceller
        );

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame(30, $this->stockService->getCurrentStock($this->goodsA->id));
        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsB->id));

        foreach ($cancelled->items as $item) {
            $orig = StockMutation::findOrFail($item->stock_mutation_id);
            $this->assertSame('reversed', $orig->status);
            $this->assertNotNull($orig->reversal);
            $this->assertSame('reversal', $orig->reversal->mutation_type);
            $this->assertSame('in', $orig->reversal->direction);
            $this->assertSame($item->quantity, $orig->reversal->quantity);
            $this->assertSame($orig->id, $orig->reversal->reversal_of_id);
        }
    }

    public function test_cancelling_mixed_goods_and_service_bon_reverses_goods_only(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 5,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
            [
                'product_id'        => $this->serviceProduct->id,
                'quantity'          => 50,
                'selling_price'     => '500.00',
                'cooperative_price' => '350.00',
            ],
        ]);

        $this->assertSame(25, $this->stockService->getCurrentStock($this->goodsA->id));
        $this->assertSame(0, StockMutation::where('product_id', $this->serviceProduct->id)->count());

        $cancelled = $this->cancellationService->cancelSale(
            $posted->id,
            'Pembatalan Bon gabungan barang dan jasa',
            $this->canceller
        );

        $this->assertSame('cancelled', $cancelled->status);

        $goodsItem = $cancelled->items->firstWhere('item_type', 'goods');
        $serviceItem = $cancelled->items->firstWhere('item_type', 'service');

        $this->assertNotNull($goodsItem->stock_mutation_id);
        $this->assertSame('reversed', StockMutation::findOrFail($goodsItem->stock_mutation_id)->status);
        $this->assertNull($serviceItem->stock_mutation_id);
        $this->assertSame(0, StockMutation::where('product_id', $this->serviceProduct->id)->count());
        $this->assertSame(30, $this->stockService->getCurrentStock($this->goodsA->id));
    }

    public function test_cancelling_service_only_bon_succeeds_without_any_stock_mutation(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->serviceProduct->id,
                'quantity'          => 20,
                'selling_price'     => '500.00',
                'cooperative_price' => '350.00',
            ],
        ]);

        $initialMutationCount = StockMutation::count();

        $cancelled = $this->cancellationService->cancelSale(
            $posted->id,
            'Batal transaksi fotocopy',
            $this->canceller
        );

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame($initialMutationCount, StockMutation::count());
        $this->assertNull($cancelled->items->first()->stock_mutation_id);
    }

    public function test_cancelling_posted_bon_succeeds_even_if_product_was_later_deactivated(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 4,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);

        $this->goodsA->update(['is_active' => false]);

        $cancelled = $this->cancellationService->cancelSale(
            $posted->id,
            'Pembatalan setelah produk dinonaktifkan di katalog',
            $this->canceller
        );

        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame(30, $this->stockService->getCurrentStock($this->goodsA->id));
    }

    // =========================================================================
    // B. BILLING GUARD
    // =========================================================================

    public function test_cancellation_is_rejected_if_one_item_is_billed_without_partial_reversal(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 5,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
            [
                'product_id'        => $this->goodsB->id,
                'quantity'          => 3,
                'selling_price'     => '20000.00',
                'cooperative_price' => '15000.00',
            ],
        ]);

        // Tandai item kedua sudah masuk billing resmi
        $itemB = $posted->items->firstWhere('product_id', $this->goodsB->id);
        $itemB->update(['billing_status' => 'billed']);
        $posted->update(['billing_status' => 'partially_billed']);

        $mutationCountBefore = StockMutation::count();

        try {
            $this->cancellationService->cancelSale($posted->id, 'Coba batalkan bon yang sudah ditagihkan', $this->canceller);
            $this->fail('Expected CannotCancelBilledSaleException was not thrown.');
        } catch (CannotCancelBilledSaleException) {
        }

        // Tidak boleh ada reversal parsial ataupun perubahan status
        $this->assertSame($mutationCountBefore, StockMutation::count());
        $this->assertSame(25, $this->stockService->getCurrentStock($this->goodsA->id));
        $this->assertSame(17, $this->stockService->getCurrentStock($this->goodsB->id));

        $posted->refresh();
        $this->assertSame('posted', $posted->status);
        $this->assertNull($posted->cancelled_at);
        foreach ($posted->items as $item) {
            $this->assertSame('posted', StockMutation::findOrFail($item->stock_mutation_id)->status);
        }
    }

    public function test_cancellation_is_rejected_for_non_unbilled_item_and_partially_billed_header(): void
    {
        // Kasus 1: Salah satu item berstatus 'non_billable' (bukan 'unbilled')
        $bonNonBillableItem = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 2,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);
        $bonNonBillableItem->items->first()->update(['billing_status' => 'non_billable']);

        $mutationCountBefore1 = StockMutation::count();
        try {
            $this->cancellationService->cancelSale($bonNonBillableItem->id, 'Item non-unbilled', $this->canceller);
            $this->fail('Expected CannotCancelBilledSaleException for non_billable item.');
        } catch (CannotCancelBilledSaleException) {
        }
        $this->assertSame($mutationCountBefore1, StockMutation::count());
        $this->assertSame('posted', $bonNonBillableItem->fresh()->status);

        // Kasus 2: Salah satu item berstatus billing_status = null
        $bonNullItem = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 2,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);
        $bonNullItem->items->first()->update(['billing_status' => null]);

        $mutationCountBefore2 = StockMutation::count();
        try {
            $this->cancellationService->cancelSale($bonNullItem->id, 'Item billing null', $this->canceller);
            $this->fail('Expected CannotCancelBilledSaleException for null item billing_status.');
        } catch (CannotCancelBilledSaleException) {
        }
        $this->assertSame($mutationCountBefore2, StockMutation::count());
        $this->assertSame('posted', $bonNullItem->fresh()->status);

        // Kasus 3: Header berstatus 'partially_billed' meskipun item belum berubah
        $bonPartiallyBilled = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsB->id,
                'quantity'          => 2,
                'selling_price'     => '20000.00',
                'cooperative_price' => '15000.00',
            ],
        ]);
        $bonPartiallyBilled->update(['billing_status' => 'partially_billed']);

        $mutationCountBefore3 = StockMutation::count();
        try {
            $this->cancellationService->cancelSale($bonPartiallyBilled->id, 'Header partially_billed', $this->canceller);
            $this->fail('Expected CannotCancelBilledSaleException for partially_billed header.');
        } catch (CannotCancelBilledSaleException) {
        }
        $this->assertSame($mutationCountBefore3, StockMutation::count());
        $this->assertSame('posted', $bonPartiallyBilled->fresh()->status);
    }

    // =========================================================================
    // C. STATE GUARD & D. REASON VALIDATION
    // =========================================================================

    public function test_state_guards_reject_not_found_draft_cancelled_direct_and_empty_sale(): void
    {
        // 1. Sale tidak ditemukan
        try {
            $this->cancellationService->cancelSale(999999, 'Tidak ada', $this->canceller);
            $this->fail('Expected ModelNotFoundException.');
        } catch (ModelNotFoundException) {
        }

        // 2. Draft tidak dapat dibatalkan melalui SaleCancellationService
        $draft = $this->draftService->createDraft([
            'transaction_date' => now()->toDateString(),
            'items'            => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => 1,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
            ],
        ], $this->creator);

        try {
            $this->cancellationService->cancelSale($draft->id, 'Coba batal draft', $this->canceller);
            $this->fail('Expected InvalidSaleStateException for draft.');
        } catch (InvalidSaleStateException) {
        }
        $this->assertSame('draft', $draft->fresh()->status);

        // 3. Cancelled tidak dapat dibatalkan ulang
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 3,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);
        $this->cancellationService->cancelSale($posted->id, 'Pembatalan pertama', $this->canceller);

        $mutationCountAfterFirstCancel = StockMutation::count();
        try {
            $this->cancellationService->cancelSale($posted->id, 'Pembatalan kedua', $this->canceller);
            $this->fail('Expected InvalidSaleStateException for already cancelled bon.');
        } catch (InvalidSaleStateException) {
        }
        $this->assertSame($mutationCountAfterFirstCancel, StockMutation::count());

        // 4. Direct sales di luar scope MVP Phase 4 ditolak
        $directPosted = Sale::create([
            'sale_number'      => 'SLS-202611-0001',
            'transaction_type' => 'direct',
            'transaction_date' => now()->toDateString(),
            'transaction_at'   => now(),
            'status'           => 'posted',
            'billing_status'   => 'non_billable',
            'created_by'       => $this->creator->id,
            'posted_by'        => $this->creator->id,
            'posted_at'        => now(),
        ]);

        try {
            $this->cancellationService->cancelSale($directPosted->id, 'Batal direct sales', $this->canceller);
            $this->fail('Expected InvalidSaleStateException for direct transaction.');
        } catch (InvalidSaleStateException) {
        }

        // 5. Posted Bon tanpa item ditolak (EmptySaleException)
        $emptyPosted = Sale::create([
            'sale_number'      => 'BON-202611-9991',
            'transaction_type' => 'bon',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Budi',
            'transaction_date' => now()->toDateString(),
            'transaction_at'   => now(),
            'status'           => 'posted',
            'billing_status'   => 'unbilled',
            'created_by'       => $this->creator->id,
            'posted_by'        => $this->creator->id,
            'posted_at'        => now(),
        ]);

        $this->expectException(EmptySaleException::class);
        $this->cancellationService->cancelSale($emptyPosted->id, 'Bon kosong', $this->canceller);
    }

    public function test_reason_validation_rejects_empty_and_whitespace_strings(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 2,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);

        try {
            $this->cancellationService->cancelSale($posted->id, '', $this->canceller);
            $this->fail('Empty reason must be rejected.');
        } catch (InvalidArgumentException) {
        }

        try {
            $this->cancellationService->cancelSale($posted->id, "   \t\r\n  ", $this->canceller);
            $this->fail('Whitespace-only reason must be rejected.');
        } catch (InvalidArgumentException) {
        }

        $this->assertSame('posted', $posted->fresh()->status);
        $this->assertSame(28, $this->stockService->getCurrentStock($this->goodsA->id));
    }

    public function test_blocks_corrupted_item_mutation_links_and_reversal_of_reversal(): void
    {
        // 1. Goods item tanpa stock_mutation_id ditolak
        $goodsMissingMutation = Sale::create([
            'sale_number'      => 'BON-202611-9992',
            'transaction_type' => 'bon',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Budi',
            'transaction_date' => now()->toDateString(),
            'transaction_at'   => now(),
            'status'           => 'posted',
            'billing_status'   => 'unbilled',
            'created_by'       => $this->creator->id,
            'posted_by'        => $this->creator->id,
            'posted_at'        => now(),
        ]);
        SaleItem::create([
            'sale_id'                    => $goodsMissingMutation->id,
            'product_id'                 => $this->goodsA->id,
            'unit_id'                    => $this->goodsA->unit_id,
            'item_type'                  => 'goods',
            'item_name_snapshot'         => $this->goodsA->name,
            'unit_name_snapshot'         => 'Pcs',
            'quantity'                   => 1,
            'selling_price'              => '5000.00',
            'cooperative_price'          => '3000.00',
            'fee_amount'                 => '2000.00',
            'subtotal_selling_price'     => '5000.00',
            'subtotal_cooperative_price' => '3000.00',
            'subtotal_fee'               => '2000.00',
            'billing_status'             => 'unbilled',
            'stock_mutation_id'          => null,
        ]);

        try {
            $this->cancellationService->cancelSale($goodsMissingMutation->id, 'Goods tanpa mutasi', $this->canceller);
            $this->fail('Expected InvalidSaleStateException for goods item missing stock_mutation_id.');
        } catch (InvalidSaleStateException) {
        }

        // 2. Service item yang memiliki stock_mutation_id ditolak
        $dummyMutation = $this->stockMutationService->postSingleMutation([
            'product_id'       => $this->goodsA->id,
            'direction'        => 'out',
            'mutation_type'    => 'sale',
            'quantity'         => 1,
            'reference_number' => 'DUMMY',
            'transaction_at'   => now(),
        ], $this->creator);

        $serviceWithMutation = Sale::create([
            'sale_number'      => 'BON-202611-9993',
            'transaction_type' => 'bon',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Budi',
            'transaction_date' => now()->toDateString(),
            'transaction_at'   => now(),
            'status'           => 'posted',
            'billing_status'   => 'unbilled',
            'created_by'       => $this->creator->id,
            'posted_by'        => $this->creator->id,
            'posted_at'        => now(),
        ]);
        SaleItem::create([
            'sale_id'                    => $serviceWithMutation->id,
            'product_id'                 => $this->serviceProduct->id,
            'unit_id'                    => $this->serviceProduct->unit_id,
            'item_type'                  => 'service',
            'item_name_snapshot'         => $this->serviceProduct->name,
            'unit_name_snapshot'         => 'Pcs',
            'quantity'                   => 1,
            'selling_price'              => '500.00',
            'cooperative_price'          => '300.00',
            'fee_amount'                 => '200.00',
            'subtotal_selling_price'     => '500.00',
            'subtotal_cooperative_price' => '300.00',
            'subtotal_fee'               => '200.00',
            'billing_status'             => 'unbilled',
            'stock_mutation_id'          => $dummyMutation->id,
        ]);

        try {
            $this->cancellationService->cancelSale($serviceWithMutation->id, 'Service bermutasi ilegal', $this->canceller);
            $this->fail('Expected InvalidSaleStateException for service item with stock_mutation_id.');
        } catch (InvalidSaleStateException) {
        }

        // 3. Reversal-of-reversal pada contra-entry yang diterbitkan oleh pembatalan ditolak oleh StockMutationService
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsB->id,
                'quantity'          => 2,
                'selling_price'     => '20000.00',
                'cooperative_price' => '15000.00',
            ],
        ]);
        $cancelled = $this->cancellationService->cancelSale($posted->id, 'Batal valid', $this->canceller);
        $contra = StockMutation::findOrFail($cancelled->items->first()->stock_mutation_id)->reversal;

        $this->expectException(CannotReverseReversalException::class);
        $this->stockMutationService->reverseTransaction($contra->id, 'Coba balik contra-entry', $this->canceller);
    }

    // =========================================================================
    // F. ATOMICITY & ROLLBACK
    // =========================================================================

    public function test_failure_on_second_item_reversal_rolls_back_first_reversal_completely(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 7,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
            [
                'product_id'        => $this->goodsB->id,
                'quantity'          => 4,
                'selling_price'     => '22000.00',
                'cooperative_price' => '18000.00',
            ],
        ]);

        $this->assertSame(23, $this->stockService->getCurrentStock($this->goodsA->id));
        $this->assertSame(16, $this->stockService->getCurrentStock($this->goodsB->id));
        $mutationCountBefore = StockMutation::count();

        // Inject fault pada panggilan reverseTransaction ke-2 setelah item ke-1 berhasil membentuk contra-entry
        $realMutationService = app(StockMutationService::class);
        $failingMutationService = new class($this->stockService, $realMutationService) extends StockMutationService {
            private int $callCount = 0;

            public function __construct(
                StockService $stockService,
                private StockMutationService $delegate
            ) {
                parent::__construct($stockService);
            }

            public function reverseTransaction(int $originalId, string $reason, User $user): StockMutation
            {
                $this->callCount++;
                if ($this->callCount === 2) {
                    throw new StockInsufficientException('Simulasi kegagalan kronologis pada reversal kedua.');
                }

                return $this->delegate->reverseTransaction($originalId, $reason, $user);
            }
        };

        $cancellationWithFault = new SaleCancellationService($failingMutationService);

        try {
            $cancellationWithFault->cancelSale($posted->id, 'Uji rollback atomik multi-item', $this->canceller);
            $this->fail('Expected StockInsufficientException was not thrown.');
        } catch (StockInsufficientException $e) {
            $this->assertSame('Simulasi kegagalan kronologis pada reversal kedua.', $e->getMessage());
        }

        // 1. Contra-entry pertama harus hilang bersih (jumlah mutasi tidak berubah)
        $this->assertSame($mutationCountBefore, StockMutation::count());
        $this->assertSame(0, StockMutation::where('mutation_type', 'reversal')->count());

        // 2. Seluruh original mutations harus tetap berstatus 'posted'
        foreach ($posted->items()->get() as $item) {
            $orig = StockMutation::findOrFail($item->stock_mutation_id);
            $this->assertSame('posted', $orig->status);
            $this->assertNull($orig->reversal);
            $this->assertSame('unbilled', $item->billing_status);
        }

        // 3. Sale harus tetap berstatus 'posted' dan 'unbilled' tanpa audit pembatalan
        $posted->refresh();
        $this->assertSame('posted', $posted->status);
        $this->assertSame('unbilled', $posted->billing_status);
        $this->assertNull($posted->cancelled_at);
        $this->assertNull($posted->cancelled_by);
        $this->assertNull($posted->cancellation_reason);

        // 4. Saldo stok kembali tepat sebelum pembatalan
        $this->assertSame(23, $this->stockService->getCurrentStock($this->goodsA->id));
        $this->assertSame(16, $this->stockService->getCurrentStock($this->goodsB->id));
    }

    public function test_already_reversed_second_mutation_fails_validation_and_keeps_first_mutation_intact(): void
    {
        $posted = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 5,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
            [
                'product_id'        => $this->goodsB->id,
                'quantity'          => 5,
                'selling_price'     => '22000.00',
                'cooperative_price' => '18000.00',
            ],
        ]);

        // Simulasikan mutasi item kedua telah dibalik secara tidak semestinya di luar SaleCancellationService
        $itemB = $posted->items->firstWhere('product_id', $this->goodsB->id);
        $this->stockMutationService->reverseTransaction(
            $itemB->stock_mutation_id,
            'Reversal manual tidak sinkron',
            $this->creator
        );

        $mutationCountBefore = StockMutation::count();

        try {
            $this->cancellationService->cancelSale($posted->id, 'Harus gagal sebelum reverse item A', $this->canceller);
            $this->fail('Expected InvalidMutationStateException was not thrown.');
        } catch (InvalidMutationStateException) {
        }

        $itemA = $posted->items->firstWhere('product_id', $this->goodsA->id);
        $this->assertSame($mutationCountBefore, StockMutation::count());
        $this->assertSame('posted', StockMutation::findOrFail($itemA->stock_mutation_id)->status);
        $this->assertSame('posted', $posted->fresh()->status);

        // Selain status 'reversed', jika contra-entry sudah ada secara tidak konsisten sementara status asli masih 'posted',
        // validasi tetap menolak dengan AlreadyReversedException sebelum reverse item lain
        $postedWithConflict = $this->createAndPostBon([
            [
                'product_id'        => $this->goodsA->id,
                'quantity'          => 2,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ],
        ]);
        $origMutId = $postedWithConflict->items->first()->stock_mutation_id;
        StockMutation::create([
            'product_id'       => $this->goodsA->id,
            'unit_id'          => $this->goodsA->unit_id,
            'mutation_type'    => 'reversal',
            'direction'        => 'in',
            'quantity'         => 2,
            'status'           => 'posted',
            'reversal_of_id'   => $origMutId,
            'transaction_at'   => now(),
            'created_by'       => $this->creator->id,
            'posted_by'        => $this->creator->id,
            'posted_at'        => now(),
        ]);

        $this->expectException(\App\Exceptions\AlreadyReversedException::class);
        $this->cancellationService->cancelSale($postedWithConflict->id, 'Contra sudah ada', $this->canceller);
    }

    // =========================================================================
    // G. INTEGRITY (TIMELINE, SNAPSHOTS, PROTECTION AGAINST RE-MUTATION)
    // =========================================================================

    public function test_cancellation_preserves_historical_timeline_snapshots_and_immutability(): void
    {
        $postingTime = now()->subDay();
        $postingDate = $postingTime->toDateString();

        $draft = $this->draftService->createDraft([
            'transaction_date' => $postingDate,
            'items'            => [
                [
                    'product_id'        => $this->goodsA->id,
                    'quantity'          => 9,
                    'selling_price'     => '5500.00',
                    'cooperative_price' => '3200.00',
                ],
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 4,
                    'selling_price'     => '1000.00',
                    'cooperative_price' => '600.00',
                ],
            ],
        ], $this->creator);

        $posted = $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Siti Aminah',
            'transaction_at' => $postingTime->format('Y-m-d H:i:s'),
        ], $this->creator);

        // Saldo historis persis sesaat setelah posting: 30 - 9 = 21
        $this->assertSame(
            21,
            $this->stockService->getBookBalanceAt($this->goodsA->id, $postingTime)
        );

        // Ubah nama produk setelah posting sebelum cancellation
        $this->goodsA->update(['name' => 'Teh Kotak Nama Baru', 'code' => 'PRD-NEW']);

        $cancelled = $this->cancellationService->cancelSale(
            $posted->id,
            'Pembatalan historis hari berikutnya',
            $this->canceller
        );

        // Saldo historis pada waktu posting TETAP 21, sedangkan saldo berjalan saat ini pulih ke 30
        $this->assertSame(
            21,
            $this->stockService->getBookBalanceAt($this->goodsA->id, $postingTime)
        );
        $this->assertSame(30, $this->stockService->getCurrentStock($this->goodsA->id));

        // Snapshot finansial dan identitas saat posting tetap utuh
        $goodsItem = $cancelled->items->firstWhere('product_id', $this->goodsA->id);
        $this->assertSame('Teh Kotak 250ml', $goodsItem->item_name_snapshot);
        $this->assertSame('PRD-TEH', $goodsItem->item_code_snapshot);
        $this->assertSame('Pcs', $goodsItem->unit_name_snapshot);
        $this->assertSame('5500.00', $goodsItem->selling_price);
        $this->assertSame('3200.00', $goodsItem->cooperative_price);
        $this->assertSame('2300.00', $goodsItem->fee_amount);
        $this->assertSame('49500.00', $goodsItem->subtotal_selling_price);
        $this->assertSame('28800.00', $goodsItem->subtotal_cooperative_price);
        $this->assertSame('20700.00', $goodsItem->subtotal_fee);
        $this->assertSame('53500.00', $cancelled->total_selling_amount);
        $this->assertSame('31200.00', $cancelled->total_cooperative_amount);
        $this->assertSame('22300.00', $cancelled->total_fee_amount);

        // Bon berstatus cancelled tidak dapat dimodifikasi, diposting ulang, atau dihapus
        try {
            $this->draftService->updateDraft($cancelled->id, ['notes' => 'Ubah'], $this->canceller);
            $this->fail('Cancelled bon must be immutable to SaleDraftService.');
        } catch (InvalidSaleStateException) {
        }

        try {
            $this->postingService->postSale($cancelled->id, [], $this->canceller);
            $this->fail('Cancelled bon must not be repostable.');
        } catch (InvalidSaleStateException) {
        }

        $this->expectException(DomainException::class);
        $cancelled->delete();
    }

    /**
     * Helper membuat draft dan langsung mempostingnya via service resmi.
     */
    private function createAndPostBon(array $items, ?string $dateTime = null): Sale
    {
        $ts = $dateTime ? \Carbon\Carbon::parse($dateTime) : now()->subHours(2);

        $draft = $this->draftService->createDraft([
            'transaction_date' => $ts->toDateString(),
            'items'            => $items,
        ], $this->creator);

        return $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Siti Aminah',
            'transaction_at' => $ts->format('Y-m-d H:i:s'),
        ], $this->creator);
    }
}

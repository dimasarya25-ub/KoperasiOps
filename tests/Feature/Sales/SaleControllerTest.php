<?php

namespace Tests\Feature\Sales;

use App\Http\Controllers\Sales\SaleCancellationController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Sales\SaleItemController;
use App\Http\Controllers\Sales\SalePostingController;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleNumberSequence;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleCancellationService;
use App\Services\SaleDraftService;
use App\Services\SalePostingService;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SaleControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private User $otherUser;
    private Branch $branch;
    private Branch $otherBranch;
    private WorkUnit $workUnit;
    private WorkUnit $otherBranchWorkUnit;
    private Product $goodsProduct;
    private Product $secondGoodsProduct;
    private Product $serviceProduct;
    private SaleDraftService $draftService;
    private SalePostingService $postingService;
    private StockMutationService $stockMutationService;
    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Utama']);
        $this->otherUser = User::factory()->create(['name' => 'Pengguna Lain']);

        $this->branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->otherBranch = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NGN', 'is_active' => true]);

        $this->workUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Siti Aminah',
            'is_active' => true,
        ]);

        $this->otherBranchWorkUnit = WorkUnit::create([
            'branch_id' => $this->otherBranch->id,
            'name'      => 'PMC Ngunut',
            'code'      => 'PMC-NGN',
            'pic_name'  => 'Rahmat',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'ATK & Minuman']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'PRD-TEH',
            'name'        => 'Teh Kotak 250ml',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->secondGoodsProduct = Product::create([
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

        $this->draftService = app(SaleDraftService::class);
        $this->postingService = app(SalePostingService::class);
        $this->stockMutationService = app(StockMutationService::class);
        $this->stockService = app(StockService::class);

        $this->stockMutationService->postSingleMutation([
            'product_id'       => $this->goodsProduct->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 15,
            'reference_number' => 'INIT-TEH',
            'transaction_at'   => '2026-11-01 08:00:00',
        ], $this->bendahara);
    }

    // =========================================================================
    // A. DRAFT OPERATIONS
    // =========================================================================

    public function test_authenticated_user_can_create_update_show_and_delete_draft_via_http(): void
    {
        // 1. Create Draft
        $createRes = $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date'    => '2026-11-25',
            'physical_bon_number' => 'BON-FISIK-01',
            'notes'               => 'Draft dari HTTP',
            'items'               => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 3,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
            ],
        ]);

        $sale = Sale::firstOrFail();
        $createRes->assertRedirect(route('sales.show', $sale->id));
        $createRes->assertSessionHas('success');

        $this->assertSame('draft', $sale->status);
        $this->assertNull($sale->sale_number);
        $this->assertSame($this->bendahara->id, $sale->created_by);
        $this->assertSame('15000.00', $sale->total_selling_amount);
        $this->assertSame(0, SaleNumberSequence::count());

        // 2. Show (JSON)
        $showRes = $this->actingAs($this->bendahara)->getJson(route('sales.show', $sale->id));
        $showRes->assertOk()->assertJsonPath('data.id', $sale->id);

        // 3. Update Draft Header
        $updateRes = $this->actingAs($this->bendahara)->put(route('sales.update', $sale->id), [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Siti Aminah',
            'transaction_at' => '2026-11-25T14:30',
            'notes'          => 'Draft diperbarui',
        ]);

        $updateRes->assertRedirect(route('sales.show', $sale->id));
        $updateRes->assertSessionHas('success');

        $sale->refresh();
        $this->assertSame('draft', $sale->status);
        $this->assertNull($sale->sale_number);
        $this->assertSame('2026-11-25 14:30:00', $sale->transaction_at->format('Y-m-d H:i:s'));
        $this->assertSame('Draft diperbarui', $sale->notes);

        // 4. Delete Draft
        $deleteRes = $this->actingAs($this->bendahara)->delete(route('sales.destroy', $sale->id));
        $deleteRes->assertRedirect('/sales');
        $deleteRes->assertSessionHas('success');
        $this->assertDatabaseMissing('sales', ['id' => $sale->id]);
    }

    public function test_sensitive_lifecycle_fields_are_rejected_and_user_cannot_forge_created_by(): void
    {
        $response = $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-25',
            'status'           => 'posted',
            'sale_number'      => 'BON-202611-9999',
            'billing_status'   => 'billed',
            'created_by'       => $this->otherUser->id,
            'transaction_type' => 'direct',
        ]);

        $response->assertSessionHasErrors([
            'status',
            'sale_number',
            'billing_status',
            'created_by',
            'transaction_type',
        ]);
        $this->assertSame(0, Sale::count());
    }

    // =========================================================================
    // B. ITEM OPERATIONS & OWNERSHIP
    // =========================================================================

    public function test_item_add_update_remove_and_cross_sale_ownership_protection(): void
    {
        $saleA = $this->draftService->createDraft(['transaction_date' => '2026-11-25'], $this->bendahara);
        $saleB = $this->draftService->createDraft(['transaction_date' => '2026-11-25'], $this->bendahara);

        // Add item ke Sale A
        $addRes = $this->actingAs($this->bendahara)->post(route('sales.items.store', $saleA->id), [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 2,
            'selling_price'     => '5000.00',
            'cooperative_price' => '3000.00',
        ]);
        $addRes->assertRedirect(route('sales.show', $saleA->id));
        $addRes->assertSessionHas('success');

        $itemA = $saleA->items()->firstOrFail();
        $this->assertSame('10000.00', $saleA->fresh()->total_selling_amount);

        // Update item Sale A
        $updRes = $this->actingAs($this->bendahara)->put(route('sales.items.update', [$saleA->id, $itemA->id]), [
            'quantity'      => 5,
            'selling_price' => '6000.00',
        ]);
        $updRes->assertRedirect(route('sales.show', $saleA->id));
        $this->assertSame('30000.00', $saleA->fresh()->total_selling_amount);

        // Item milik Sale A tidak boleh diubah atau dihapus melalui route Sale B (404)
        $crossUpdate = $this->actingAs($this->bendahara)->put(route('sales.items.update', [$saleB->id, $itemA->id]), [
            'quantity' => 1,
        ]);
        $crossUpdate->assertNotFound();

        $crossDelete = $this->actingAs($this->bendahara)->delete(route('sales.items.destroy', [$saleB->id, $itemA->id]));
        $crossDelete->assertNotFound();
        $this->assertSame(5, $itemA->fresh()->quantity);

        // Remove item Sale A
        $delRes = $this->actingAs($this->bendahara)->delete(route('sales.items.destroy', [$saleA->id, $itemA->id]));
        $delRes->assertRedirect(route('sales.show', $saleA->id));
        $this->assertSame('0.00', $saleA->fresh()->total_selling_amount);
        $this->assertSame(0, $saleA->items()->count());
    }

    // =========================================================================
    // C. POSTING OPERATIONS
    // =========================================================================

    public function test_posting_succeeds_with_valid_payload_and_deducts_stock_without_utc_shift(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 6,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 10,
                    'selling_price'     => '500.00',
                    'cooperative_price' => '300.00',
                ],
            ],
        ], $this->bendahara);

        $res = $this->actingAs($this->bendahara)->post(route('sales.post', $draft->id), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Siti Aminah',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T14:15',
        ]);

        $res->assertRedirect(route('sales.show', $draft->id));
        $res->assertSessionHas('success');

        $draft->refresh();
        $this->assertSame('posted', $draft->status);
        $this->assertSame('BON-202611-0001', $draft->sale_number);
        $this->assertSame('2026-11-25 14:15:00', $draft->transaction_at->format('Y-m-d H:i:s'));
        $this->assertSame($this->bendahara->id, $draft->posted_by);
        $this->assertSame(9, $this->stockService->getCurrentStock($this->goodsProduct->id));
    }

    public function test_posting_rejects_invalid_transaction_at_insufficient_stock_and_direct_sales(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 50, // Melebihi stok 15
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
            ],
        ], $this->bendahara);

        // 1. Invalid transaction_at (date-only)
        $badDateTime = $this->actingAs($this->bendahara)->post(route('sales.post', $draft->id), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Budi',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25',
        ]);
        $badDateTime->assertSessionHasErrors(['transaction_at']);

        // 2. Stock insufficient -> redirect with treasurer-friendly error & full rollback
        $insuffHtml = $this->actingAs($this->bendahara)->from(route('sales.show', $draft->id))
            ->post(route('sales.post', $draft->id), [
                'branch_id'        => $this->branch->id,
                'work_unit_id'     => $this->workUnit->id,
                'pic_name'         => 'Budi',
                'transaction_date' => '2026-11-25',
                'transaction_at'   => '2026-11-25T10:00',
            ]);
        $insuffHtml->assertRedirect(route('sales.show', $draft->id));
        $insuffHtml->assertSessionHasErrors(['stock']);
        $insuffHtml->assertSessionHas('error');
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertNull($draft->fresh()->sale_number);
        $this->assertSame(0, SaleNumberSequence::count());

        // 3. Direct Sales ditolak (409 JSON)
        $directSale = Sale::create([
            'transaction_type' => 'direct',
            'transaction_date' => '2026-11-25',
            'status'           => 'draft',
            'created_by'       => $this->bendahara->id,
        ]);
        $directRes = $this->actingAs($this->bendahara)->postJson(route('sales.post', $directSale->id), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Umum',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T10:00',
        ]);
        $directRes->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
    }

    // =========================================================================
    // D. CANCELLATION OPERATIONS
    // =========================================================================

    public function test_cancellation_succeeds_and_enforces_reason_billed_guard_and_no_double_cancel(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 5,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
            ],
        ], $this->bendahara);

        $posted = $this->postingService->postSale($draft->id, [
            'branch_id'      => $this->branch->id,
            'work_unit_id'   => $this->workUnit->id,
            'pic_name'       => 'Siti Aminah',
            'transaction_at' => '2026-11-25 10:00:00',
        ], $this->bendahara);

        // 1. Reason kosong ditolak
        $noReason = $this->actingAs($this->bendahara)->post(route('sales.cancel', $posted->id), [
            'cancellation_reason' => '   ',
        ]);
        $noReason->assertSessionHasErrors(['cancellation_reason']);

        // 2. Billed Bon ditolak (409 JSON)
        $item = $posted->items()->firstOrFail();
        $item->update(['billing_status' => 'billed']);
        $billedRes = $this->actingAs($this->bendahara)->postJson(route('sales.cancel', $posted->id), [
            'cancellation_reason' => 'Coba batal bon billed',
        ]);
        $billedRes->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
        $this->assertSame('posted', $posted->fresh()->status);

        // Kembalikan status unbilled lalu batalkan resmi via HTTP
        $item->update(['billing_status' => 'unbilled']);
        $cancelOk = $this->actingAs($this->bendahara)->post(route('sales.cancel', $posted->id), [
            'cancellation_reason' => 'Salah catat pengambilan unit',
        ]);
        $cancelOk->assertRedirect(route('sales.show', $posted->id));
        $cancelOk->assertSessionHas('success');

        $posted->refresh();
        $this->assertSame('cancelled', $posted->status);
        $this->assertSame($this->bendahara->id, $posted->cancelled_by);
        $this->assertSame('Salah catat pengambilan unit', $posted->cancellation_reason);
        $this->assertSame(15, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // 3. Cancelled Bon tidak dapat dibatalkan ulang (409 JSON / flash error HTML)
        $doubleCancelJson = $this->actingAs($this->bendahara)->postJson(route('sales.cancel', $posted->id), [
            'cancellation_reason' => 'Batal ulang',
        ]);
        $doubleCancelJson->assertStatus(409);

        $doubleCancelHtml = $this->actingAs($this->bendahara)->from(route('sales.show', $posted->id))
            ->post(route('sales.cancel', $posted->id), [
                'cancellation_reason' => 'Batal ulang',
            ]);
        $doubleCancelHtml->assertRedirect(route('sales.show', $posted->id));
        $doubleCancelHtml->assertSessionHas('error');
    }

    // =========================================================================
    // E. EXCEPTION MAPPING (404, 422, 409, 500)
    // =========================================================================

    public function test_exception_mapping_covers_404_validation_conflict_overflow_and_500_without_masking(): void
    {
        // 1. 404 Not Found (JSON & HTML)
        $this->actingAs($this->bendahara)->getJson(route('sales.show', 999999))->assertNotFound();
        $this->actingAs($this->bendahara)->postJson(route('sales.post', 999999), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Budi',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T10:00',
        ])->assertNotFound();

        // 2. Domain validation: InvalidWorkUnitBranchException (422 JSON)
        $draft = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 1,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '3000.00',
                ],
            ],
        ], $this->bendahara);

        $mismatchRes = $this->actingAs($this->bendahara)->postJson(route('sales.post', $draft->id), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->otherBranchWorkUnit->id,
            'pic_name'         => 'Budi',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T10:00',
        ]);
        $mismatchRes->assertStatus(422)->assertJsonValidationErrors(['work_unit_id']);

        // 3. DecimalOverflowException (422 JSON)
        $overflowRes = $this->actingAs($this->bendahara)->postJson(route('sales.store'), [
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => 2,
                    'selling_price'     => '5000000000000.00',
                    'cooperative_price' => '1000.00',
                ],
            ],
        ]);
        $overflowRes->assertStatus(422)->assertJsonPath('error_type', 'decimal_overflow');

        // 4. InvalidSaleStateException (409 JSON saat memposting ulang Bon cancelled/posted)
        $this->actingAs($this->bendahara)->postJson(route('sales.cancel', $draft->id), [
            'cancellation_reason' => 'Draft tidak boleh dicancel',
        ])->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
    }

    public function test_unexpected_exception_returns_http_500_without_masking_or_leaking_trace(): void
    {
        // 5. Unexpected Exception TIDAK disamarkan menjadi 422 -> tetap HTTP 500
        $throwingDraftService = new class($this->app->make(\App\Services\SaleFinancialCalculator::class)) extends SaleDraftService {
            public function createDraft(array $payload, User $user): Sale
            {
                throw new RuntimeException('Kegagalan tak terduga internal');
            }
        };
        $this->app->instance(SaleDraftService::class, $throwingDraftService);

        config(['app.debug' => false]);
        $serverErrorRes = $this->actingAs($this->bendahara)->postJson(route('sales.store'), [
            'transaction_date' => '2026-11-25',
        ]);
        $serverErrorRes->assertStatus(500);
        $this->assertStringNotContainsString('Kegagalan tak terduga internal', $serverErrorRes->getContent());
    }

    // =========================================================================
    // F. SECURITY & DELEGATION
    // =========================================================================

    public function test_unauthenticated_requests_are_rejected_and_controller_delegates_to_domain_services(): void
    {
        $draft = $this->draftService->createDraft(['transaction_date' => '2026-11-25'], $this->bendahara);

        // Unauthenticated HTML -> redirect login; JSON -> 401
        $this->post(route('sales.store'), ['transaction_date' => '2026-11-25'])->assertRedirect(route('login'));
        $this->postJson(route('sales.store'), ['transaction_date' => '2026-11-25'])->assertUnauthorized();
        $this->postJson(route('sales.post', $draft->id), [])->assertUnauthorized();
        $this->postJson(route('sales.cancel', $draft->id), [])->assertUnauthorized();
        $this->deleteJson(route('sales.destroy', $draft->id))->assertUnauthorized();

        // Verifikasi Controller mendelegasikan langsung ke Domain Service (tidak mem-bypass)
        $spyPosting = $this->mock(SalePostingService::class);
        $spyPosting->shouldReceive('postSale')
            ->once()
            ->with(
                $draft->id,
                [
                    'branch_id'        => $this->branch->id,
                    'work_unit_id'     => $this->workUnit->id,
                    'pic_name'         => 'Siti Aminah',
                    'transaction_date' => '2026-11-25',
                    'transaction_at'   => '2026-11-25T10:00',
                ],
                \Mockery::on(fn ($u) => $u instanceof User && $u->id === $this->bendahara->id)
            )
            ->andReturn($draft);

        $this->actingAs($this->bendahara)->postJson(route('sales.post', $draft->id), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Siti Aminah',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T10:00',
        ])->assertOk();
    }
}

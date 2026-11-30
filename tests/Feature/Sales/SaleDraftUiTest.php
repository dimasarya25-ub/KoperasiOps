<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleCancellationService;
use App\Services\SaleDraftService;
use App\Services\SalePostingService;
use App\Services\StockMutationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleDraftUiTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private User $otherUser;
    private Branch $activeBranch;
    private Branch $otherBranch;
    private Branch $inactiveBranch;
    private WorkUnit $activeWorkUnit;
    private WorkUnit $otherBranchWorkUnit;
    private Product $activeGoods;
    private Product $activeService;
    private Product $inactiveProduct;
    private SaleDraftService $draftService;
    private SalePostingService $postingService;
    private SaleCancellationService $cancellationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Draft UI']);
        $this->otherUser = User::factory()->create(['name' => 'Akun Lain']);

        $this->activeBranch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->otherBranch = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NGN', 'is_active' => true]);
        $this->inactiveBranch = Branch::create(['name' => 'KCP Tutup', 'code' => 'KCP-OFF', 'is_active' => false]);

        $this->activeWorkUnit = WorkUnit::create([
            'branch_id' => $this->activeBranch->id,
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

        $category = Category::create(['name' => 'ATK & Layanan']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->activeGoods = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'ATK-100',
            'name'        => 'Map Plastik BNI',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->activeService = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'JSA-200',
            'name'        => 'Jasa Fotocopy Berkas',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $this->inactiveProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'OFF-999',
            'name'        => 'Produk Discontinued',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => false,
        ]);

        $this->draftService = app(SaleDraftService::class);
        $this->postingService = app(SalePostingService::class);
        $this->cancellationService = app(SaleCancellationService::class);

        app(StockMutationService::class)->postSingleMutation([
            'product_id'       => $this->activeGoods->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 50,
            'reference_number' => 'INIT-DRAFT-UI',
            'transaction_at'   => '2026-11-01 08:00:00',
        ], $this->bendahara);
    }

    // =========================================================================
    // A. CREATE PAGE
    // =========================================================================

    public function test_unauthenticated_access_to_create_and_edit_pages_is_rejected(): void
    {
        $draft = $this->draftService->createDraft(['transaction_date' => '2026-11-25'], $this->bendahara);

        $this->get(route('sales.create'))->assertRedirect(route('login'));
        $this->get(route('sales.edit', $draft->id))->assertRedirect(route('login'));
    }

    public function test_create_page_lists_only_active_branches_and_active_products_without_transaction_at_fallback(): void
    {
        $response = $this->actingAs($this->bendahara)->get(route('sales.create'));

        $response->assertStatus(200)
            ->assertViewIs('sales.create')
            ->assertSee('Buat Draft Bon Unit Kerja BNI')
            ->assertSee('KCU Tulungagung')
            ->assertDontSee('KCP Tutup')
            ->assertSee('Map Plastik BNI')
            ->assertSee('Jasa Fotocopy Berkas')
            ->assertDontSee('Produk Discontinued');

        // Input transaction_at pada draft baru harus kosong (tidak memakai now()/00:00 fallback)
        $html = $response->getContent();
        $this->assertMatchesRegularExpression('/id="transaction_at"[^>]*value=""/', $html);
    }

    public function test_create_draft_flow_saves_without_sale_number_and_shows_validation_errors(): void
    {
        // 1. Submit invalid input -> validation errors + old input retained
        $invalidRes = $this->from(route('sales.create'))
            ->actingAs($this->bendahara)
            ->post(route('sales.store'), [
                'transaction_date' => 'invalid-date',
                'branch_id'        => $this->activeBranch->id,
                'work_unit_id'     => $this->activeWorkUnit->id,
                'pic_name'         => 'Siti Old Input',
                'items'            => [
                    [
                        'product_id'        => $this->activeGoods->id,
                        'quantity'          => 2,
                        'selling_price'     => '10000.00',
                        'cooperative_price' => '15000.00', // fee negatif -> service exception 422
                    ],
                ],
            ]);

        $invalidRes->assertRedirect(route('sales.create'));
        $invalidRes->assertSessionHasErrors(['transaction_date']);
        $this->assertSame(0, Sale::count());

        // 2. Valid create draft submission with goods + service items & nullable transaction_at
        $storeRes = $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date'    => '2026-11-25',
            'transaction_at'      => '',
            'branch_id'           => $this->activeBranch->id,
            'work_unit_id'        => $this->activeWorkUnit->id,
            'pic_name'            => 'Siti Aminah',
            'physical_bon_number' => 'FISIK-CREATE-01',
            'notes'               => 'Draft UI Create',
            'items'               => [
                [
                    'product_id'        => $this->activeGoods->id,
                    'quantity'          => 4,
                    'selling_price'     => '12500.50',
                    'cooperative_price' => '10000.25',
                    'notes'             => 'Baris barang',
                ],
                [
                    'product_id'        => $this->activeService->id,
                    'quantity'          => 2,
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '0.00',
                ],
            ],
        ]);

        $sale = Sale::firstOrFail();
        $storeRes->assertRedirect(route('sales.show', $sale->id));
        $storeRes->assertSessionHas('success');

        $this->assertSame('draft', $sale->status);
        $this->assertNull($sale->sale_number);
        $this->assertNull($sale->transaction_at);
        $this->assertSame('60002.00', $sale->total_selling_amount);
        $this->assertSame('40001.00', $sale->total_cooperative_amount);
        $this->assertSame('20001.00', $sale->total_fee_amount);
    }

    // =========================================================================
    // B. EDIT PAGE & NON-DRAFT PROTECTION
    // =========================================================================

    public function test_edit_page_loads_draft_header_and_items_and_blocks_posted_or_cancelled_bon(): void
    {
        $draft = $this->draftService->createDraft([
            'transaction_date'    => '2026-11-25',
            'transaction_at'      => '2026-11-25T14:30',
            'branch_id'           => $this->activeBranch->id,
            'work_unit_id'        => $this->activeWorkUnit->id,
            'pic_name'            => 'Siti Aminah',
            'physical_bon_number' => 'FISIK-EDIT-01',
            'notes'               => 'Catatan awal draft',
            'items'               => [
                [
                    'product_id'        => $this->activeGoods->id,
                    'quantity'          => 3,
                    'selling_price'     => '20000.00',
                    'cooperative_price' => '15000.00',
                ],
            ],
        ], $this->bendahara);

        // 1. Draft editable -> renders edit view with existing items & active work unit
        $editRes = $this->actingAs($this->bendahara)->get(route('sales.edit', $draft->id));
        $editRes->assertStatus(200)
            ->assertViewIs('sales.edit')
            ->assertSee("Edit Draft Bon #{$draft->id}")
            ->assertSee('FISIK-EDIT-01')
            ->assertSee('2026-11-25T14:30')
            ->assertSee('Frontliner')
            ->assertDontSee('PMC Ngunut')
            ->assertSee('Map Plastik BNI')
            ->assertSee('Rp 60.000,00');

        // Update header via PATCH
        $this->actingAs($this->bendahara)->patchJson(route('sales.update', $draft->id), [
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->otherBranch->id,
            'work_unit_id'     => $this->otherBranchWorkUnit->id,
            'pic_name'         => 'Rahmat',
            'notes'            => 'Header diupdate via edit flow',
        ])->assertOk();

        $draft->refresh();
        $this->assertSame($this->otherBranch->id, $draft->branch_id);
        $this->assertSame($this->otherBranchWorkUnit->id, $draft->work_unit_id);
        $this->assertSame('Rahmat', $draft->pic_name);

        // 2. Posted Bon -> tidak boleh membuka edit page (arahkan ke show + error)
        $posted = $this->postingService->postSale($draft->id, [
            'transaction_at' => '2026-11-25T15:00',
        ], $this->bendahara);

        $this->actingAs($this->bendahara)
            ->get(route('sales.edit', $posted->id))
            ->assertRedirect(route('sales.show', $posted->id))
            ->assertSessionHas('error');

        $this->actingAs($this->bendahara)
            ->getJson(route('sales.edit', $posted->id))
            ->assertStatus(409);

        // 3. Cancelled Bon -> tidak boleh membuka edit page
        $this->cancellationService->cancelSale($posted->id, 'Batal audit edit', $this->bendahara);

        $this->actingAs($this->bendahara)
            ->get(route('sales.edit', $posted->id))
            ->assertRedirect(route('sales.show', $posted->id))
            ->assertSessionHas('error');

        // 4. Direct sale -> 404
        $direct = Sale::create([
            'transaction_type'     => 'direct',
            'transaction_date'     => '2026-11-25',
            'status'               => 'draft',
            'total_selling_amount' => '10000.00',
            'total_fee_amount'     => '0.00',
            'created_by'           => $this->bendahara->id,
        ]);
        $this->actingAs($this->bendahara)->get(route('sales.edit', $direct->id))->assertNotFound();
    }

    // =========================================================================
    // C & D. WORK UNIT LOOKUP & DYNAMIC ITEM MANAGEMENT ON EDIT
    // =========================================================================

    public function test_work_unit_lookup_and_dynamic_item_crud_rejects_duplicates_and_respects_ownership(): void
    {
        // WorkUnit lookup isolated per branch
        $this->actingAs($this->bendahara)
            ->getJson(route('sales.lookups.work-units', ['branch_id' => $this->activeBranch->id]))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Frontliner'])
            ->assertJsonMissing(['name' => 'PMC Ngunut']);

        $draftA = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->activeBranch->id,
            'work_unit_id'     => $this->activeWorkUnit->id,
        ], $this->bendahara);

        $draftB = $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
        ], $this->bendahara);

        // 1. Add Item (POST)
        $addRes = $this->actingAs($this->bendahara)->postJson(route('sales.items.store', $draftA->id), [
            'product_id'        => $this->activeGoods->id,
            'quantity'          => 2,
            'selling_price'     => '25000.00',
            'cooperative_price' => '20000.00',
            'notes'             => 'Item A',
        ]);
        $addRes->assertStatus(201);
        $itemId = (int) $addRes->json('data.id');
        $this->assertSame('50000.00', $draftA->fresh()->total_selling_amount);

        // 2. Duplicate product rejected on same Bon (422)
        $this->actingAs($this->bendahara)->postJson(route('sales.items.store', $draftA->id), [
            'product_id'        => $this->activeGoods->id,
            'quantity'          => 1,
            'selling_price'     => '25000.00',
            'cooperative_price' => '20000.00',
        ])->assertStatus(422);

        // 3. Add service item & update goods item (PATCH)
        $this->actingAs($this->bendahara)->postJson(route('sales.items.store', $draftA->id), [
            'product_id'        => $this->activeService->id,
            'quantity'          => 3,
            'selling_price'     => '10000.00',
            'cooperative_price' => '0.00',
        ])->assertStatus(201);

        $this->actingAs($this->bendahara)->patchJson(route('sales.items.update', [$draftA->id, $itemId]), [
            'product_id'        => $this->activeGoods->id,
            'quantity'          => 4,
            'selling_price'     => '25000.00',
            'cooperative_price' => '20000.00',
        ])->assertStatus(200);

        $this->assertSame('130000.00', $draftA->fresh()->total_selling_amount);

        // 4. Cross-Bon ownership blocked (404)
        $this->actingAs($this->bendahara)
            ->deleteJson(route('sales.items.destroy', [$draftB->id, $itemId]))
            ->assertNotFound();

        // 5. Delete item (DELETE)
        $this->actingAs($this->bendahara)
            ->deleteJson(route('sales.items.destroy', [$draftA->id, $itemId]))
            ->assertStatus(200)
            ->assertJsonPath('data.total_selling_amount', '30000.00');
    }

    // =========================================================================
    // E & F. JS DECIMAL-SAFE ARCHITECTURE & SECURITY
    // =========================================================================

    public function test_decimal_calculator_and_draft_scripts_avoid_float_currency_arithmetic_and_enforce_security(): void
    {
        $calculatorJs = file_get_contents(resource_path('js/sales/decimal-calculator.js'));
        $createJs = file_get_contents(resource_path('js/sales/draft-create.js'));
        $editJs = file_get_contents(resource_path('js/sales/draft-edit.js'));
        $lookupJs = file_get_contents(resource_path('js/sales/work-unit-lookup.js'));

        $this->assertNotFalse($calculatorJs);
        $this->assertStringContainsString('BigInt', $calculatorJs);
        $this->assertStringContainsString('999999999999999n', $calculatorJs);

        foreach ([$calculatorJs, $createJs, $editJs] as $source) {
            $this->assertStringNotContainsString('parseFloat', $source);
            $this->assertDoesNotMatchRegularExpression('/\bNumber\s*\(/', $source);
        }

        // Ensure CSRF token + same-origin credentials on Fetch requests
        $this->assertStringContainsString('X-CSRF-TOKEN', $editJs);
        $this->assertStringContainsString('same-origin', $editJs);
        $this->assertStringContainsString('same-origin', $lookupJs);

        // Sensitive lifecycle fields & client totals still rejected by FormRequests
        $this->actingAs($this->bendahara)->postJson(route('sales.store'), [
            'transaction_date'     => '2026-11-25',
            'total_selling_amount' => '999999.00',
            'status'               => 'posted',
            'sale_number'          => 'BON-202611-7777',
            'created_by'           => $this->otherUser->id,
        ])->assertStatus(422)->assertJsonValidationErrors([
            'total_selling_amount',
            'status',
            'sale_number',
            'created_by',
        ]);

        // Unauthenticated Fetch rejected with 401
        $draft = $this->draftService->createDraft(['transaction_date' => '2026-11-25'], $this->bendahara);
        auth()->logout();
        $this->patchJson(route('sales.update', $draft->id), ['pic_name' => 'Anon'])->assertStatus(401);
        $this->postJson(route('sales.items.store', $draft->id), [])->assertStatus(401);
    }
}

<?php

namespace Tests\Feature\Sales;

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
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Milestone 4.5 — Phase 4 Integration Acceptance Tests.
 *
 * Memverifikasi integrasi penuh lintas fase:
 * Master Data (Phase 2) -> Inventory Ledger (Phase 3) -> Sales/Bon (Phase 4) -> Inventory Card & History.
 */
class SaleIntegrationAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private Category $category;
    private Unit $unitRim;
    private Unit $unitPaket;
    private Branch $branchUtama;
    private WorkUnit $workUnitFrontliner;
    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create([
            'name'  => 'Bendahara Acceptance',
            'email' => 'bendahara-uat@koperasi.test',
        ]);

        $this->category = Category::create(['name' => 'ATK & Layanan Operasional', 'is_active' => true]);
        $this->unitRim = Unit::create(['name' => 'Rim', 'symbol' => 'rim', 'is_active' => true]);
        $this->unitPaket = Unit::create(['name' => 'Paket', 'symbol' => 'pkt', 'is_active' => true]);

        $this->branchUtama = Branch::create([
            'name'      => 'KC Tulungagung',
            'code'      => 'KC-TA',
            'is_active' => true,
        ]);

        $this->workUnitFrontliner = WorkUnit::create([
            'branch_id' => $this->branchUtama->id,
            'name'      => 'Unit Layanan Nasabah',
            'code'      => 'ULN-01',
            'pic_name'  => 'Rina Kusuma',
            'is_active' => true,
        ]);

        $this->stockService = app(StockService::class);
    }

    /**
     * Skenario 1: End-to-End Happy Path Barang (Master Data -> Initial Stock -> Draft Bon -> Tambah Item -> Posting -> Inventory Deduction & Card/History).
     */
    public function test_scenario_1_end_to_end_goods_bon_lifecycle_and_inventory_ledger_integration(): void
    {
        $goods = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'BRG-HVS-A4',
            'name'        => 'Kertas HVS A4 80gr',
            'type'        => 'goods',
            'min_stock'   => 10,
            'is_active'   => true,
        ]);

        // 1. Catat saldo awal melalui HTTP modul Inventory (Phase 3)
        $initResponse = $this->actingAs($this->bendahara)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $goods->id,
            'quantity'       => 100,
            'transaction_at' => '2026-11-27 08:00:00',
            'reason'         => 'Saldo awal pengadaan ATK Q4',
        ]);
        $initResponse->assertRedirect(route('inventory.overview'));
        $initResponse->assertSessionHas('success');
        $this->assertSame(100, $this->stockService->getCurrentStock($goods->id));

        // 2. Verifikasi lookup unit kerja aktif berdasarkan cabang
        $lookupResponse = $this->actingAs($this->bendahara)->getJson(
            route('sales.lookups.work-units', ['branch_id' => $this->branchUtama->id])
        );
        $lookupResponse->assertOk()
            ->assertJsonFragment([
                'id'   => $this->workUnitFrontliner->id,
                'name' => 'Unit Layanan Nasabah',
            ]);

        // 3. Buat Draft Bon melalui HTTP (Phase 4)
        $createResponse = $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date'    => '2026-11-27',
            'physical_bon_number' => 'BON-FISIK-001',
            'branch_id'           => $this->branchUtama->id,
            'work_unit_id'        => $this->workUnitFrontliner->id,
            'pic_name'            => 'Rina Kusuma',
            'notes'               => 'Kebutuhan operasional bulan November',
        ]);

        $sale = Sale::firstOrFail();
        $createResponse->assertRedirect(route('sales.show', $sale));
        $this->assertSame('draft', $sale->status);
        $this->assertNull($sale->sale_number);

        // 4. Tambahkan item barang ke draft -> stok tidak boleh berkurang selama masih draft
        $addItemResponse = $this->actingAs($this->bendahara)->post(route('sales.items.store', $sale), [
            'product_id'        => $goods->id,
            'quantity'          => 12,
            'selling_price'     => '55000.00',
            'cooperative_price' => '48500.00',
            'notes'             => '1 dus isi 12 rim',
        ]);
        $addItemResponse->assertRedirect(route('sales.show', $sale));

        $sale->refresh();
        $this->assertSame('660000.00', $sale->total_selling_amount);
        $this->assertSame('582000.00', $sale->total_cooperative_amount);
        $this->assertSame('78000.00', $sale->total_fee_amount);
        $this->assertSame(0, bccomp((string) $sale->getRawOriginal('total_selling_amount'), '660000.00', 2));
        $this->assertSame(0, bccomp((string) $sale->getRawOriginal('total_cooperative_amount'), '582000.00', 2));
        $this->assertSame(0, bccomp((string) $sale->getRawOriginal('total_fee_amount'), '78000.00', 2));
        $this->assertSame(100, $this->stockService->getCurrentStock($goods->id));

        // 5. Posting Bon dengan timestamp eksplisit Asia/Jakarta
        $postResponse = $this->actingAs($this->bendahara)->post(route('sales.post', $sale), [
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'transaction_date' => '2026-11-27',
            'transaction_at'   => '2026-11-27T14:30',
        ]);
        $postResponse->assertRedirect(route('sales.show', $sale));
        $postResponse->assertSessionHas('success');

        $sale->refresh();
        $this->assertSame('posted', $sale->status);
        $this->assertSame('unbilled', $sale->billing_status);
        $this->assertMatchesRegularExpression('/^BON-202611-\d{4}$/', $sale->sale_number);
        $this->assertNotNull($sale->posted_at);
        $this->assertSame($this->bendahara->id, $sale->posted_by);

        $saleItem = $sale->items()->firstOrFail();
        $this->assertSame('Kertas HVS A4 80gr', $saleItem->item_name_snapshot);
        $this->assertSame('BRG-HVS-A4', $saleItem->item_code_snapshot);
        $this->assertSame('Rim', $saleItem->unit_name_snapshot);
        $this->assertNotNull($saleItem->stock_mutation_id);

        // 6. Verifikasi StockMutation terhubung dan saldo stok terpotong
        $mutation = StockMutation::findOrFail($saleItem->stock_mutation_id);
        $this->assertSame('sale', $mutation->mutation_type);
        $this->assertSame('out', $mutation->direction);
        $this->assertSame(12, $mutation->quantity);
        $this->assertSame('posted', $mutation->status);
        $this->assertSame($sale->sale_number, $mutation->reference_number);
        $this->assertSame(88, $this->stockService->getCurrentStock($goods->id));

        // 7. Verifikasi visibilitas pada halaman Sales UI & Inventory Card/History UI
        $this->actingAs($this->bendahara)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($sale->sale_number);

        $this->actingAs($this->bendahara)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('Kertas HVS A4 80gr')
            ->assertSee('660.000,00');

        $this->actingAs($this->bendahara)
            ->get(route('inventory.history.index', ['product_id' => $goods->id]))
            ->assertOk()
            ->assertSee($sale->sale_number);

        $this->actingAs($this->bendahara)
            ->get(route('inventory.card', $goods))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('88');
    }

    /**
     * Skenario 2: End-to-End Happy Path Jasa (Service) tanpa Mutasi Stok.
     */
    public function test_scenario_2_service_only_bon_posts_without_creating_stock_mutations(): void
    {
        $service = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPaket->id,
            'code'        => 'JSA-BDR-01',
            'name'        => 'Jasa Jilid & Laminating Dokumen',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        // Produk bertipe service dilarang memiliki saldo awal persediaan
        $this->actingAs($this->bendahara)
            ->post(route('inventory.initial-stock.store'), [
                'product_id'     => $service->id,
                'quantity'       => 10,
                'transaction_at' => '2026-11-27 08:00:00',
            ])
            ->assertSessionHasErrors('product_id');

        // Buat Draft Bon + item jasa sekaligus melalui store
        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'items'            => [
                [
                    'product_id'        => $service->id,
                    'quantity'          => 3,
                    'selling_price'     => '50000.00',
                    'cooperative_price' => '42500.00',
                    'notes'             => 'Jilid hard cover berkas kredit',
                ],
            ],
        ])->assertRedirect();

        $sale = Sale::firstOrFail();

        $this->actingAs($this->bendahara)->post(route('sales.post', $sale), [
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'transaction_date' => '2026-11-27',
            'transaction_at'   => '2026-11-27 10:15:00',
        ])->assertRedirect(route('sales.show', $sale));

        $sale->refresh();
        $item = $sale->items()->firstOrFail();

        $this->assertSame('posted', $sale->status);
        $this->assertSame('unbilled', $sale->billing_status);
        $this->assertSame('service', $item->item_type);
        $this->assertNull($item->stock_mutation_id);
        $this->assertSame('150000.00', $sale->total_selling_amount);
        $this->assertSame('127500.00', $sale->total_cooperative_amount);
        $this->assertSame('22500.00', $sale->total_fee_amount);
        $this->assertSame(0, bccomp((string) $sale->getRawOriginal('total_selling_amount'), '150000.00', 2));
        $this->assertSame(0, bccomp((string) $sale->getRawOriginal('total_cooperative_amount'), '127500.00', 2));
        $this->assertSame(0, bccomp((string) $sale->getRawOriginal('total_fee_amount'), '22500.00', 2));

        $this->assertSame(0, StockMutation::where('product_id', $service->id)->count());
        $this->assertSame(0, StockMutation::where('reference_number', $sale->sale_number)->count());
    }

    /**
     * Skenario 3: Validasi Stok Tidak Cukup & Atomic Rollback Saat Posting.
     */
    public function test_scenario_3_insufficient_stock_rolls_back_posting_atomically_without_incrementing_sequence(): void
    {
        $goods = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'BRG-TNT-01',
            'name'        => 'Toner Printer Laser',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        $this->actingAs($this->bendahara)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $goods->id,
            'quantity'       => 5,
            'transaction_at' => '2026-11-27 08:00:00',
        ]);

        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'items'            => [
                [
                    'product_id'        => $goods->id,
                    'quantity'          => 10,
                    'selling_price'     => '300000.00',
                    'cooperative_price' => '275000.00',
                ],
            ],
        ]);

        $sale = Sale::firstOrFail();

        // Uji via JSON endpoint agar status code domain error terverifikasi eksplisit (422)
        $postJsonResponse = $this->actingAs($this->bendahara)->postJson(route('sales.post', $sale), [
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'transaction_date' => '2026-11-27',
            'transaction_at'   => '2026-11-27T11:00',
        ]);
        $postJsonResponse->assertStatus(422);

        // Uji juga via HTML redirect agar user UI mendapat flash error tanpa kehilangan draft
        $postHtmlResponse = $this->actingAs($this->bendahara)
            ->from(route('sales.show', $sale))
            ->post(route('sales.post', $sale), [
                'branch_id'        => $this->branchUtama->id,
                'work_unit_id'     => $this->workUnitFrontliner->id,
                'pic_name'         => 'Rina Kusuma',
                'transaction_date' => '2026-11-27',
                'transaction_at'   => '2026-11-27T11:00',
            ]);
        $postHtmlResponse->assertRedirect(route('sales.show', $sale));
        $postHtmlResponse->assertSessionHas('error');

        $sale->refresh();
        $item = $sale->items()->firstOrFail();

        $this->assertSame('draft', $sale->status);
        $this->assertNull($sale->sale_number);
        $this->assertNull($sale->posted_at);
        $this->assertNull($sale->posted_by);
        $this->assertNull($item->stock_mutation_id);
        $this->assertSame(0, SaleNumberSequence::count());
        $this->assertSame(0, StockMutation::where('mutation_type', 'sale')->count());
        $this->assertSame(5, $this->stockService->getCurrentStock($goods->id));
    }

    /**
     * Skenario 4: Pembatalan Bon Unbilled (Campuran Barang + Jasa) & Pemulihan Stok via Contra-Entry Reversal.
     */
    public function test_scenario_4_cancelling_unbilled_mixed_bon_reverses_goods_stock_and_preserves_ledger_audit_trail(): void
    {
        $goods = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'BRG-MAP-01',
            'name'        => 'Stopmap Folio BNI',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $service = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPaket->id,
            'code'        => 'JSA-CTK-01',
            'name'        => 'Jasa Cetak Kop Map',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $this->actingAs($this->bendahara)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $goods->id,
            'quantity'       => 20,
            'transaction_at' => '2026-11-27 07:30:00',
        ]);

        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'items'            => [
                [
                    'product_id'        => $goods->id,
                    'quantity'          => 7,
                    'selling_price'     => '10000.00',
                    'cooperative_price' => '8000.00',
                ],
                [
                    'product_id'        => $service->id,
                    'quantity'          => 2,
                    'selling_price'     => '25000.00',
                    'cooperative_price' => '20000.00',
                ],
            ],
        ]);

        $sale = Sale::firstOrFail();

        $this->actingAs($this->bendahara)->post(route('sales.post', $sale), [
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'transaction_date' => '2026-11-27',
            'transaction_at'   => '2026-11-27 09:00:00',
        ])->assertRedirect(route('sales.show', $sale));

        $this->assertSame(13, $this->stockService->getCurrentStock($goods->id));

        $goodsItem = $sale->items()->where('item_type', 'goods')->firstOrFail();
        $serviceItem = $sale->items()->where('item_type', 'service')->firstOrFail();
        $originalSaleMutationId = $goodsItem->stock_mutation_id;
        $this->assertNotNull($originalSaleMutationId);
        $this->assertNull($serviceItem->stock_mutation_id);

        // Batalkan Bon melalui HTTP
        $cancelResponse = $this->actingAs($this->bendahara)->post(route('sales.cancel', $sale), [
            'cancellation_reason' => '   Permintaan dibatalkan oleh kepala unit kerja   ',
        ]);
        $cancelResponse->assertRedirect(route('sales.show', $sale));
        $cancelResponse->assertSessionHas('success');

        $sale->refresh();
        $this->assertSame('cancelled', $sale->status);
        $this->assertSame('Permintaan dibatalkan oleh kepala unit kerja', $sale->cancellation_reason);
        $this->assertSame($this->bendahara->id, $sale->cancelled_by);
        $this->assertNotNull($sale->cancelled_at);

        // Saldo stok pulih ke 20 dan mutasi asli berstatus 'reversed' (tidak pernah dihapus)
        $this->assertSame(20, $this->stockService->getCurrentStock($goods->id));

        $originalMutation = StockMutation::findOrFail($originalSaleMutationId);
        $this->assertSame('reversed', $originalMutation->status);

        $reversalMutation = StockMutation::where('reversal_of_id', $originalSaleMutationId)->firstOrFail();
        $this->assertSame('reversal', $reversalMutation->mutation_type);
        $this->assertSame('in', $reversalMutation->direction);
        $this->assertSame(7, $reversalMutation->quantity);
        $this->assertSame('posted', $reversalMutation->status);

        // Pastikan tidak ada mutasi tambahan untuk produk jasa
        $this->assertSame(0, StockMutation::where('product_id', $service->id)->count());

        // Kartu stok & detail Bon sama-sama memantulkan pemulihan ini
        $this->actingAs($this->bendahara)
            ->get(route('inventory.card', $goods))
            ->assertOk()
            ->assertSee($sale->sale_number)
            ->assertSee('20');

        $this->actingAs($this->bendahara)
            ->get(route('sales.show', $sale))
            ->assertOk()
            ->assertSee('Permintaan dibatalkan oleh kepala unit kerja');
    }

    /**
     * Skenario 5: Proteksi Anti-Pembatalan Saat Item Sudah Ditagih (Billed).
     */
    public function test_scenario_5_cannot_cancel_posted_bon_when_any_item_is_billed(): void
    {
        $goods = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'BRG-AMP-01',
            'name'        => 'Amplop Kabinet BNI',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->actingAs($this->bendahara)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $goods->id,
            'quantity'       => 15,
            'transaction_at' => '2026-11-27 08:00:00',
        ]);

        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'items'            => [
                [
                    'product_id'        => $goods->id,
                    'quantity'          => 4,
                    'selling_price'     => '20000.00',
                    'cooperative_price' => '17500.00',
                ],
            ],
        ]);

        $sale = Sale::firstOrFail();

        $this->actingAs($this->bendahara)->post(route('sales.post', $sale), [
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'transaction_date' => '2026-11-27',
            'transaction_at'   => '2026-11-27 10:00:00',
        ]);

        $this->assertSame(11, $this->stockService->getCurrentStock($goods->id));

        // Simulasikan item sudah ditagih oleh modul Billing (Phase 5 boundary)
        $item = $sale->items()->firstOrFail();
        $item->update(['billing_status' => 'billed']);

        $jsonResponse = $this->actingAs($this->bendahara)->postJson(route('sales.cancel', $sale), [
            'cancellation_reason' => 'Mencoba membatalkan bon yang sudah ditagih',
        ]);
        $jsonResponse->assertStatus(409);

        $htmlResponse = $this->actingAs($this->bendahara)
            ->from(route('sales.show', $sale))
            ->post(route('sales.cancel', $sale), [
                'cancellation_reason' => 'Mencoba membatalkan bon yang sudah ditagih',
            ]);
        $htmlResponse->assertRedirect(route('sales.show', $sale));
        $htmlResponse->assertSessionHas('error');

        $sale->refresh();
        $this->assertSame('posted', $sale->status);
        $this->assertNull($sale->cancelled_at);
        $this->assertSame(11, $this->stockService->getCurrentStock($goods->id));
        $this->assertSame(0, StockMutation::where('mutation_type', 'reversal')->count());
    }

    /**
     * Skenario 6: Isolasi Kepemilikan Item Lintas Bon, Auth Middleware, dan Keamanan Penghapusan Draft vs Posted.
     */
    public function test_scenario_6_cross_bon_item_isolation_auth_guard_and_lifecycle_delete_protection(): void
    {
        $productA = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'BRG-ISO-01',
            'name'        => 'Buku Register Kas',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        $productB = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPaket->id,
            'code'        => 'JSA-ISO-02',
            'name'        => 'Jasa Pengiriman Dokumen',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        // Guest tanpa login harus ditolak seluruh endpoint Sales (sebelum sesi login dibuat)
        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->getJson(route('sales.lookups.work-units', ['branch_id' => $this->branchUtama->id]))->assertUnauthorized();

        $this->actingAs($this->bendahara)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $productA->id,
            'quantity'       => 25,
            'transaction_at' => '2026-11-27 08:00:00',
        ]);

        // Buat Bon 1 dan Bon 2
        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'PIC Bon Satu',
            'items'            => [
                [
                    'product_id'        => $productA->id,
                    'quantity'          => 5,
                    'selling_price'     => '40000.00',
                    'cooperative_price' => '35000.00',
                ],
            ],
        ]);

        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'PIC Bon Dua',
            'items'            => [
                [
                    'product_id'        => $productB->id,
                    'quantity'          => 1,
                    'selling_price'     => '60000.00',
                    'cooperative_price' => '50000.00',
                ],
            ],
        ]);

        $sale1 = Sale::where('pic_name', 'PIC Bon Satu')->firstOrFail();
        $sale2 = Sale::where('pic_name', 'PIC Bon Dua')->firstOrFail();
        $item1 = $sale1->items()->firstOrFail();

        // Cross-Bon ownership tampering: memanipulasi item milik Bon 1 lewat URL Bon 2 harus gagal 404
        $this->actingAs($this->bendahara)
            ->putJson(route('sales.items.update', ['sale' => $sale2->id, 'item' => $item1->id]), [
                'quantity'          => 99,
                'selling_price'     => '1.00',
                'cooperative_price' => '1.00',
            ])
            ->assertNotFound();

        $this->actingAs($this->bendahara)
            ->deleteJson(route('sales.items.destroy', ['sale' => $sale2->id, 'item' => $item1->id]))
            ->assertNotFound();

        $item1->refresh();
        $sale1->refresh();
        $this->assertSame(5, $item1->quantity);
        $this->assertSame('200000.00', $sale1->total_selling_amount);
        $this->assertSame(0, bccomp((string) $sale1->getRawOriginal('total_selling_amount'), '200000.00', 2));

        // Post Bon 1 -> hapus Bon 2 (draft) harus berhasil, namun hapus Bon 1 (posted) harus ditolak
        $this->actingAs($this->bendahara)->post(route('sales.post', $sale1), [
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'PIC Bon Satu',
            'transaction_date' => '2026-11-27',
            'transaction_at'   => '2026-11-27 13:00:00',
        ]);
        $sale1->refresh();

        $this->actingAs($this->bendahara)
            ->delete(route('sales.destroy', $sale2))
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sales', ['id' => $sale2->id]);
        $this->assertDatabaseMissing('sale_items', ['sale_id' => $sale2->id]);

        $this->actingAs($this->bendahara)
            ->deleteJson(route('sales.destroy', $sale1))
            ->assertStatus(409);

        $this->assertDatabaseHas('sales', ['id' => $sale1->id, 'status' => 'posted']);
        $this->assertSame(20, $this->stockService->getCurrentStock($productA->id));
    }

    /**
     * Skenario 7: Sinkronisasi & Immutabilitas Snapshot Saat Master Data Berubah / Dinonaktifkan.
     */
    public function test_scenario_7_master_data_changes_preserve_posted_snapshots_and_guard_open_draft_posting(): void
    {
        $branchAlt = Branch::create(['name' => 'KC Kediri', 'code' => 'KC-KDR', 'is_active' => true]);
        $workUnitAlt = WorkUnit::create([
            'branch_id' => $branchAlt->id,
            'name'      => 'Unit Kredit',
            'code'      => 'UKR-01',
            'pic_name'  => 'Budi Hartono',
            'is_active' => true,
        ]);

        $goodsOld = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'BRG-LMA-01',
            'name'        => 'Pulpen Gel Biru Lama',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        $goodsReplacement = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPaket->id,
            'code'        => 'BRG-BRU-01',
            'name'        => 'Pulpen Gel Biru Baru',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        $serviceProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'JSA-SNP-01',
            'name'        => 'Jasa Fotocopy Arsip',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $this->actingAs($this->bendahara)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $goodsOld->id,
            'quantity'       => 30,
            'transaction_at' => '2026-11-27 08:00:00',
        ]);
        $this->actingAs($this->bendahara)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $goodsReplacement->id,
            'quantity'       => 30,
            'transaction_at' => '2026-11-27 08:00:00',
        ]);

        // 1. Buat & posting Bon A sebelum Master Data berubah
        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'items'            => [
                [
                    'product_id'        => $goodsOld->id,
                    'quantity'          => 3,
                    'selling_price'     => '12000.00',
                    'cooperative_price' => '10000.00',
                ],
                [
                    'product_id'        => $serviceProduct->id,
                    'quantity'          => 1,
                    'selling_price'     => '50000.00',
                    'cooperative_price' => '45000.00',
                ],
            ],
        ]);
        $postedSale = Sale::where('pic_name', 'Rina Kusuma')->firstOrFail();

        $this->actingAs($this->bendahara)->post(route('sales.post', $postedSale), [
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Rina Kusuma',
            'transaction_date' => '2026-11-27',
            'transaction_at'   => '2026-11-27 09:30:00',
        ]);
        $postedSale->refresh();

        // 2. Buat Draft Bon B sebelum Master Data diubah / dinonaktifkan
        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-27',
            'branch_id'        => $this->branchUtama->id,
            'work_unit_id'     => $this->workUnitFrontliner->id,
            'pic_name'         => 'Draft Terpengaruh Master',
            'items'            => [
                [
                    'product_id'        => $goodsOld->id,
                    'quantity'          => 2,
                    'selling_price'     => '12000.00',
                    'cooperative_price' => '10000.00',
                ],
                [
                    'product_id'        => $serviceProduct->id,
                    'quantity'          => 2,
                    'selling_price'     => '50000.00',
                    'cooperative_price' => '45000.00',
                ],
            ],
        ]);
        $draftSale = Sale::where('pic_name', 'Draft Terpengaruh Master')->firstOrFail();

        // 3. Ubah Master Data via HTTP:
        //    - Ubah nama, kode, dan satuan produk jasa (Rim -> Paket)
        //    - Nonaktifkan goodsOld
        $this->actingAs($this->bendahara)->put(route('master.products.update', $serviceProduct), [
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitPaket->id,
            'code'        => 'JSA-SNP-REV2',
            'name'        => 'Jasa Fotocopy & Scanning Arsip',
            'type'        => 'service',
            'is_active'   => true,
        ])->assertRedirect(route('master.products.index'));

        $this->actingAs($this->bendahara)->put(route('master.products.update', $goodsOld), [
            'category_id' => $this->category->id,
            'unit_id'     => $this->unitRim->id,
            'code'        => 'BRG-LMA-01-OFF',
            'name'        => 'Pulpen Gel Biru Lama (Discontinued)',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => false,
        ])->assertRedirect(route('master.products.index'));

        // Nonaktifkan cabang utama
        $this->actingAs($this->bendahara)->put(route('master.branches.update', $this->branchUtama), [
            'name'      => 'KC Tulungagung (Nonaktif)',
            'code'      => 'KC-TA',
            'is_active' => false,
        ])->assertRedirect(route('master.branches.index'));

        // 4. Snapshot pada Bon A yang sudah posted MUST NOT CHANGE
        $postedGoodsItem = $postedSale->items()->where('product_id', $goodsOld->id)->firstOrFail();
        $postedServiceItem = $postedSale->items()->where('product_id', $serviceProduct->id)->firstOrFail();

        $this->assertSame('Pulpen Gel Biru Lama', $postedGoodsItem->item_name_snapshot);
        $this->assertSame('BRG-LMA-01', $postedGoodsItem->item_code_snapshot);
        $this->assertSame('Rim', $postedGoodsItem->unit_name_snapshot);
        $this->assertSame('Jasa Fotocopy Arsip', $postedServiceItem->item_name_snapshot);
        $this->assertSame('JSA-SNP-01', $postedServiceItem->item_code_snapshot);
        $this->assertSame('Rim', $postedServiceItem->unit_name_snapshot);

        $this->actingAs($this->bendahara)
            ->get(route('sales.show', $postedSale))
            ->assertOk()
            ->assertSee('Pulpen Gel Biru Lama')
            ->assertSee('Jasa Fotocopy Arsip');

        // 5. Posting Draft Bon B saat cabang/produk nonaktif harus ditolak bersih (422)
        $this->actingAs($this->bendahara)
            ->postJson(route('sales.post', $draftSale), [
                'branch_id'        => $this->branchUtama->id,
                'work_unit_id'     => $this->workUnitFrontliner->id,
                'pic_name'         => 'Draft Terpengaruh Master',
                'transaction_date' => '2026-11-27',
                'transaction_at'   => '2026-11-27 11:30:00',
            ])
            ->assertStatus(422);

        $draftSale->refresh();
        $this->assertSame('draft', $draftSale->status);
        $this->assertSame(27, $this->stockService->getCurrentStock($goodsOld->id));

        // 6. Perbarui Draft Bon B ke Cabang/Unit Kerja/Produk aktif pengganti -> Posting berhasil
        $inactiveGoodsItem = $draftSale->items()->where('product_id', $goodsOld->id)->firstOrFail();
        $this->actingAs($this->bendahara)
            ->delete(route('sales.items.destroy', ['sale' => $draftSale->id, 'item' => $inactiveGoodsItem->id]))
            ->assertRedirect(route('sales.show', $draftSale));

        $this->actingAs($this->bendahara)
            ->post(route('sales.items.store', $draftSale), [
                'product_id'        => $goodsReplacement->id,
                'quantity'          => 2,
                'selling_price'     => '15000.00',
                'cooperative_price' => '12500.00',
            ])
            ->assertRedirect(route('sales.show', $draftSale));

        $this->actingAs($this->bendahara)
            ->put(route('sales.update', $draftSale), [
                'transaction_date' => '2026-11-27',
                'branch_id'        => $branchAlt->id,
                'work_unit_id'     => $workUnitAlt->id,
                'pic_name'         => 'Budi Hartono',
            ])
            ->assertRedirect(route('sales.show', $draftSale));

        $this->actingAs($this->bendahara)
            ->post(route('sales.post', $draftSale), [
                'branch_id'        => $branchAlt->id,
                'work_unit_id'     => $workUnitAlt->id,
                'pic_name'         => 'Budi Hartono',
                'transaction_date' => '2026-11-27',
                'transaction_at'   => '2026-11-27 14:00:00',
            ])
            ->assertRedirect(route('sales.show', $draftSale));

        $draftSale->refresh();
        $this->assertSame('posted', $draftSale->status);
        $this->assertSame(28, $this->stockService->getCurrentStock($goodsReplacement->id));

        // Sesuai [L-02]: item jasa pada draft memakai unit terbaru ('Paket') tanpa mengubah harga draft yang sudah diinput
        $draftServiceItem = $draftSale->items()->where('product_id', $serviceProduct->id)->firstOrFail();
        $this->assertSame('Paket', $draftServiceItem->unit_name_snapshot);
        $this->assertSame('Jasa Fotocopy & Scanning Arsip', $draftServiceItem->item_name_snapshot);
        $this->assertSame('50000.00', $draftServiceItem->selling_price);
        $this->assertSame('45000.00', $draftServiceItem->cooperative_price);
        $this->assertSame(0, bccomp((string) $draftServiceItem->getRawOriginal('selling_price'), '50000.00', 2));
        $this->assertSame(0, bccomp((string) $draftServiceItem->getRawOriginal('cooperative_price'), '45000.00', 2));

        // Pastikan Bon A tetap tidak berubah setelah Bon B diposting
        $postedServiceItem->refresh();
        $this->assertSame('Rim', $postedServiceItem->unit_name_snapshot);
        $this->assertSame('Jasa Fotocopy Arsip', $postedServiceItem->item_name_snapshot);
    }
}

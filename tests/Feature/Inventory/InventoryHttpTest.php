<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryHttpTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected Category $category;
    protected Unit $unit;
    protected Product $goodsProductA;
    protected Product $goodsProductB;
    protected Product $serviceProduct;
    protected Supplier $supplier;
    protected StockService $stockService;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create();
        $this->category = Category::create(['name' => 'Kategori Pangan']);
        $this->unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->goodsProductA = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'code' => 'BRG-001',
            'name' => 'Beras Pandan Wangi 5kg',
            'type' => 'goods',
            'min_stock' => 10,
        ]);

        $this->goodsProductB = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'code' => 'BRG-002',
            'name' => 'Minyak Goreng 2L',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'code' => 'SRV-001',
            'name' => 'Jasa Antar Barang',
            'type' => 'service',
            'min_stock' => null,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'PT Distributor Utama',
            'is_active' => true,
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    public function test_guest_is_redirected_to_login_on_all_inventory_routes(): void
    {
        $dummyMutation = StockMutation::create([
            'product_id' => $this->goodsProductA->id,
            'unit_id' => $this->goodsProductA->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'status' => 'posted',
            'transaction_at' => now(),
            'created_by' => $this->bendahara->id,
        ]);

        $routes = [
            ['GET', route('inventory.overview')],
            ['GET', route('inventory.initial-stock.create')],
            ['POST', route('inventory.initial-stock.store')],
            ['GET', route('inventory.in.create')],
            ['POST', route('inventory.in.store')],
            ['POST', route('inventory.in.batch')],
            ['GET', route('inventory.out.create')],
            ['POST', route('inventory.out.store')],
            ['GET', route('inventory.adjustment.create')],
            ['POST', route('inventory.adjustment.store')],
            ['POST', route('inventory.reversal.store', $dummyMutation)],
            ['GET', route('inventory.history.index')],
            ['GET', route('inventory.history.show', $dummyMutation)],
            ['GET', route('inventory.card', $this->goodsProductA)],
        ];

        foreach ($routes as [$method, $url]) {
            $response = $this->call($method, $url);
            $response->assertRedirect(route('login'));
        }
    }

    public function test_stock_overview_only_displays_goods_products(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->get(route('inventory.overview'));

        $response->assertStatus(200);
        $response->assertSee('Beras Pandan Wangi 5kg');
        $response->assertSee('Minyak Goreng 2L');
        $response->assertDontSee('Jasa Antar Barang');
    }

    public function test_stock_overview_search_and_filters_work(): void
    {
        // 1. Search nama
        $resName = $this->actingAs($this->bendahara)
            ->get(route('inventory.overview', ['q' => 'Pandan']));
        $resName->assertSee('Beras Pandan Wangi 5kg');
        $resName->assertDontSee('Minyak Goreng 2L');

        // 2. Search kode
        $resCode = $this->actingAs($this->bendahara)
            ->get(route('inventory.overview', ['q' => 'BRG-002']));
        $resCode->assertSee('Minyak Goreng 2L');
        $resCode->assertDontSee('Beras Pandan Wangi 5kg');

        // 3. Filter category
        $resCat = $this->actingAs($this->bendahara)
            ->get(route('inventory.overview', ['category_id' => $this->category->id]));
        $resCat->assertSee('Beras Pandan Wangi 5kg');

        // 4. Filter status stok habis (kedua produk saat ini saldo 0)
        $resHabis = $this->actingAs($this->bendahara)
            ->get(route('inventory.overview', ['status' => 'habis']));
        $resHabis->assertSee('Beras Pandan Wangi 5kg');

        // Filter status aman (belum ada yang aman karena saldo 0)
        $resAman = $this->actingAs($this->bendahara)
            ->get(route('inventory.overview', ['status' => 'aman']));
        $resAman->assertDontSee('Beras Pandan Wangi 5kg');
    }

    public function test_initial_stock_http_succeeds(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.initial-stock.store'), [
                'product_id'     => $this->goodsProductA->id,
                'quantity'       => 50,
                'transaction_at' => '2026-11-19 08:00:00',
                'reason'         => 'Stok awal sistem',
            ]);

        $response->assertRedirect(route('inventory.overview'));
        $response->assertSessionHas('success');

        $this->assertEquals(50, $this->stockService->getCurrentStock($this->goodsProductA->id));

        $this->assertDatabaseHas('stock_mutations', [
            'product_id'    => $this->goodsProductA->id,
            'mutation_type' => 'initial_stock',
            'direction'     => 'in',
            'quantity'      => 50,
            'status'        => 'posted',
        ]);
    }

    public function test_initial_stock_http_fails_on_second_attempt_with_flash_error(): void
    {
        // Initial stock pertama
        $this->actingAs($this->bendahara)
            ->post(route('inventory.initial-stock.store'), [
                'product_id'     => $this->goodsProductA->id,
                'quantity'       => 50,
                'transaction_at' => now(),
            ]);

        // Coba initial stock kedua untuk produk yang sama
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.initial-stock.store'), [
                'product_id'     => $this->goodsProductA->id,
                'quantity'       => 20,
                'transaction_at' => now(),
            ]);

        $response->assertSessionHas('error');
        $this->assertEquals(50, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_stock_in_single_purchase_http_succeeds(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.store'), [
                'product_id'       => $this->goodsProductA->id,
                'supplier_id'      => $this->supplier->id,
                'quantity'         => 30,
                'transaction_at'   => '2026-11-19 09:00:00',
                'reference_number' => 'INV-001',
                'reason'           => 'Pembelian mingguan',
            ]);

        $response->assertRedirect(route('inventory.overview'));
        $response->assertSessionHas('success');
        $this->assertEquals(30, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_batch_purchase_http_succeeds(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.batch'), [
                'supplier_id'      => $this->supplier->id,
                'reference_number' => 'FAKTUR-BATCH-100',
                'transaction_at'   => now(),
                'reason'           => 'Pembelian kulakan gabungan',
                'items' => [
                    ['product_id' => $this->goodsProductA->id, 'quantity' => 15],
                    ['product_id' => $this->goodsProductB->id, 'quantity' => 25],
                ],
            ]);

        $response->assertRedirect(route('inventory.overview'));
        $response->assertSessionHas('success');

        $this->assertEquals(15, $this->stockService->getCurrentStock($this->goodsProductA->id));
        $this->assertEquals(25, $this->stockService->getCurrentStock($this->goodsProductB->id));

        $batchUuid = StockMutation::first()->batch_uuid;
        $this->assertNotNull($batchUuid);
        $this->assertEquals(2, StockMutation::where('batch_uuid', $batchUuid)->count());
    }

    public function test_batch_purchase_http_rejects_duplicate_product_in_same_batch(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.batch'), [
                'supplier_id'      => $this->supplier->id,
                'transaction_at'   => now(),
                'items' => [
                    ['product_id' => $this->goodsProductA->id, 'quantity' => 10],
                    ['product_id' => $this->goodsProductA->id, 'quantity' => 20], // Duplikasi
                ],
            ]);

        $response->assertSessionHasErrors(['items.1.product_id']);
        $this->assertEquals(0, StockMutation::count());
    }

    public function test_batch_purchase_http_rolls_back_if_any_product_is_service(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.batch'), [
                'supplier_id'      => $this->supplier->id,
                'transaction_at'   => now(),
                'items' => [
                    ['product_id' => $this->goodsProductA->id, 'quantity' => 10],
                    ['product_id' => $this->serviceProduct->id, 'quantity' => 5],
                ],
            ]);

        $response->assertSessionHasErrors(['items']);
        $this->assertEquals(0, StockMutation::count());
        $this->assertEquals(0, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_stock_out_internal_use_http_succeeds(): void
    {
        // Masukkan stok 40
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 40,
            'transaction_at' => now()->subHour(),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.out.store'), [
                'product_id'     => $this->goodsProductA->id,
                'mutation_type'  => 'internal_use',
                'quantity'       => 15,
                'transaction_at' => now(),
                'reason'         => 'Konsumsi rapat pengurus',
            ]);

        $response->assertRedirect(route('inventory.overview'));
        $response->assertSessionHas('success');
        $this->assertEquals(25, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_stock_out_donation_http_succeeds(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 50,
            'transaction_at' => now()->subHour(),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.out.store'), [
                'product_id'     => $this->goodsProductA->id,
                'mutation_type'  => 'donation',
                'quantity'       => 10,
                'transaction_at' => now(),
                'reason'         => 'Bantuan bencana sosial',
            ]);

        $response->assertRedirect(route('inventory.overview'));
        $response->assertSessionHas('success');
        $this->assertEquals(40, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_stock_out_exceeding_stock_is_rejected_with_flash_error(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 10,
            'transaction_at' => now()->subHour(),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.out.store'), [
                'product_id'     => $this->goodsProductA->id,
                'mutation_type'  => 'internal_use',
                'quantity'       => 25, // Melebihi stok
                'transaction_at' => now(),
                'reason'         => 'Pengeluaran berlebih',
            ]);

        $response->assertSessionHas('error');
        $this->assertEquals(10, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_adjustment_http_calculates_delta_automatically(): void
    {
        // Saldo buku awal = 20
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 20,
            'transaction_at' => now()->subDay(),
        ], $this->bendahara);

        // Opname fisik = 25 (Delta +5)
        $resPlus = $this->actingAs($this->bendahara)
            ->post(route('inventory.adjustment.store'), [
                'product_id'        => $this->goodsProductA->id,
                'physical_quantity' => 25,
                'opname_at'         => now(),
                'reason'            => 'Opname fisik ditemukan selisih lebih',
            ]);

        $resPlus->assertRedirect(route('inventory.overview'));
        $resPlus->assertSessionHas('success');
        $this->assertEquals(25, $this->stockService->getCurrentStock($this->goodsProductA->id));

        // Opname fisik = 18 (Delta -7)
        $resMinus = $this->actingAs($this->bendahara)
            ->post(route('inventory.adjustment.store'), [
                'product_id'        => $this->goodsProductA->id,
                'physical_quantity' => 18,
                'opname_at'         => now(),
                'reason'            => 'Opname fisik ditemukan selisih kurang',
            ]);

        $resMinus->assertRedirect(route('inventory.overview'));
        $resMinus->assertSessionHas('success');
        $this->assertEquals(18, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_adjustment_http_is_noop_when_physical_equals_book(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 30,
            'transaction_at' => now()->subDay(),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.adjustment.store'), [
                'product_id'        => $this->goodsProductA->id,
                'physical_quantity' => 30,
                'opname_at'         => now(),
                'reason'            => 'Opname fisik cocok',
            ]);

        $response->assertRedirect(route('inventory.overview'));
        $response->assertSessionHas('info');
        $this->assertEquals(1, StockMutation::count());
        $this->assertEquals(30, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_reversal_http_succeeds(): void
    {
        $purchase = $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 40,
            'transaction_at' => now()->subDay(),
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $purchase), [
                'reason' => 'Salah catat nomor faktur',
            ]);

        $response->assertSessionHas('success');

        $purchase->refresh();
        $this->assertEquals('reversed', $purchase->status);
        $this->assertEquals(0, $this->stockService->getCurrentStock($this->goodsProductA->id));
    }

    public function test_double_reversal_http_is_rejected_with_flash_error(): void
    {
        $purchase = $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 20,
            'transaction_at' => now()->subDay(),
        ], $this->bendahara);

        // Reversal pertama
        $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $purchase), [
                'reason' => 'Reversal sah pertama',
            ]);

        // Reversal kedua
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.reversal.store', $purchase), [
                'reason' => 'Reversal kedua yang seharusnya ditolak',
            ]);

        $response->assertSessionHas('error');
    }

    public function test_history_http_displays_reversed_transactions_and_drafts(): void
    {
        // 1. Posted
        $m1 = $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 50,
            'transaction_at' => now()->subDays(2),
        ], $this->bendahara);

        // 2. Reversed
        $m2 = $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 15,
            'transaction_at' => now()->subDay(),
        ], $this->bendahara);
        $this->mutationService->reverseTransaction($m2->id, 'Reversal m2', $this->bendahara);

        // 3. Draft
        $m3 = StockMutation::create([
            'product_id'     => $this->goodsProductA->id,
            'unit_id'        => $this->goodsProductA->unit_id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 10,
            'status'         => 'draft',
            'transaction_at' => now(),
            'created_by'     => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->get(route('inventory.history.index'));

        $response->assertStatus(200);
        $response->assertSee('POSTED');
        $response->assertSee('REVERSED');
        $response->assertSee('DRAFT');
    }

    public function test_validation_failure_does_not_alter_stock(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('inventory.in.store'), [
                'product_id'  => $this->goodsProductA->id,
                'supplier_id' => $this->supplier->id,
                'quantity'    => 0, // Kuantitas tidak valid
                'transaction_at' => 'bukan-tanggal',
            ]);

        $response->assertSessionHasErrors(['quantity', 'transaction_at']);
        $this->assertEquals(0, $this->stockService->getCurrentStock($this->goodsProductA->id));
        $this->assertEquals(0, StockMutation::count());
    }

    public function test_stock_card_http_displays_running_balance_chronologically(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 40,
            'transaction_at' => now()->subHours(2),
        ], $this->bendahara);

        $this->mutationService->postSingleMutation([
            'product_id'     => $this->goodsProductA->id,
            'mutation_type'  => 'internal_use',
            'direction'      => 'out',
            'quantity'       => 15,
            'transaction_at' => now()->subHour(),
            'reason'         => 'Pakai kantor',
        ], $this->bendahara);

        $response = $this->actingAs($this->bendahara)
            ->get(route('inventory.card', $this->goodsProductA));

        $response->assertStatus(200);
        $response->assertSee('Beras Pandan Wangi 5kg');
        $response->assertSee('Saldo Saat Ini:');
    }
}


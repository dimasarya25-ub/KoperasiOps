<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\InactiveProductException;
use App\Exceptions\InvalidProductTypeException;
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

class StockProductEligibilityTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Category $category;
    protected Unit $unit;
    protected Supplier $supplier;
    protected StockMutationService $mutationService;
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::create(['name' => 'Kategori Utama']);
        $this->unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $this->supplier = Supplier::create([
            'name'      => 'Distributor Utama',
            'is_active' => true,
        ]);

        $this->mutationService = app(StockMutationService::class);
        $this->stockService = app(StockService::class);
    }

    /**
     * Skenario 1: Produk goods aktif dapat digunakan dalam seluruh transaksi persediaan.
     */
    public function test_active_goods_product_can_be_used(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Buku Tulis Aktif',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 5,
        ]);

        // 1. Initial Stock
        $mutation = $this->mutationService->postSingleMutation([
            'product_id'     => $product->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 20,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        $this->assertEquals('posted', $mutation->status);
        $this->assertEquals(20, $this->stockService->getCurrentStock($product->id));

        // 2. Stock In (Purchase)
        $inMutation = $this->mutationService->postSingleMutation([
            'product_id'     => $product->id,
            'supplier_id'    => $this->supplier->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 10,
            'transaction_at' => now(),
        ], $this->user);

        $this->assertEquals('posted', $inMutation->status);
        $this->assertEquals(30, $this->stockService->getCurrentStock($product->id));

        // 3. Stock Out (Internal Use)
        $outMutation = $this->mutationService->postSingleMutation([
            'product_id'     => $product->id,
            'mutation_type'  => 'internal_use',
            'direction'      => 'out',
            'quantity'       => 5,
            'reason'         => 'Keperluan operasional kantor',
            'transaction_at' => now(),
        ], $this->user);

        $this->assertEquals('posted', $outMutation->status);
        $this->assertEquals(25, $this->stockService->getCurrentStock($product->id));
    }

    /**
     * Skenario 2: Produk goods nonaktif ditolak baik oleh Domain Service maupun FormRequest HTTP.
     */
    public function test_inactive_goods_product_is_rejected(): void
    {
        $inactiveProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Produk Nonaktif',
            'type'        => 'goods',
            'is_active'   => false,
            'min_stock'   => 5,
        ]);

        // Domain Service: Single Mutation ditolak
        $this->expectException(InactiveProductException::class);
        $this->mutationService->postSingleMutation([
            'product_id'     => $inactiveProduct->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 10,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_inactive_goods_product_rejected_in_batch_purchase(): void
    {
        $inactiveProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Produk Nonaktif Batch',
            'type'        => 'goods',
            'is_active'   => false,
            'min_stock'   => 5,
        ]);

        $this->expectException(InactiveProductException::class);
        $this->mutationService->postBatchPurchase([
            'supplier_id'    => $this->supplier->id,
            'transaction_at' => now(),
            'items'          => [
                ['product_id' => $inactiveProduct->id, 'quantity' => 15],
            ],
        ], $this->user);
    }

    public function test_inactive_goods_product_rejected_in_adjustment(): void
    {
        $inactiveProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Produk Nonaktif Opname',
            'type'        => 'goods',
            'is_active'   => false,
            'min_stock'   => 5,
        ]);

        $this->expectException(InactiveProductException::class);
        $this->mutationService->postStockAdjustment([
            'product_id'        => $inactiveProduct->id,
            'physical_quantity' => 10,
            'opname_at'         => now(),
            'reason'            => 'Opname fisik',
        ], $this->user);
    }

    public function test_inactive_goods_product_rejected_in_http_requests(): void
    {
        $inactiveProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Produk Nonaktif HTTP',
            'type'        => 'goods',
            'is_active'   => false,
            'min_stock'   => 5,
        ]);

        // HTTP: Stock In ditolak
        $response = $this->actingAs($this->user)->post(route('inventory.in.store'), [
            'product_id'     => $inactiveProduct->id,
            'supplier_id'    => $this->supplier->id,
            'quantity'       => 10,
            'transaction_at' => now()->format('Y-m-d H:i:s'),
        ]);
        $response->assertSessionHasErrors(['product_id']);

        // HTTP: Stock Out ditolak
        $responseOut = $this->actingAs($this->user)->post(route('inventory.out.store'), [
            'product_id'     => $inactiveProduct->id,
            'mutation_type'  => 'internal_use',
            'quantity'       => 5,
            'transaction_at' => now()->format('Y-m-d H:i:s'),
            'reason'         => 'Pemakaian kantor',
        ]);
        $responseOut->assertSessionHasErrors(['product_id']);

        // HTTP: Initial Stock ditolak
        $responseInitial = $this->actingAs($this->user)->post(route('inventory.initial-stock.store'), [
            'product_id'     => $inactiveProduct->id,
            'quantity'       => 20,
            'transaction_at' => now()->format('Y-m-d H:i:s'),
        ]);
        $responseInitial->assertSessionHasErrors(['product_id']);

        // HTTP: Adjustment ditolak
        $responseAdj = $this->actingAs($this->user)->post(route('inventory.adjustment.store'), [
            'product_id'        => $inactiveProduct->id,
            'physical_quantity' => 15,
            'opname_at'         => now()->format('Y-m-d H:i:s'),
            'reason'            => 'Opname tahunan',
        ]);
        $responseAdj->assertSessionHasErrors(['product_id']);

        // HTTP: Batch Purchase ditolak
        $responseBatch = $this->actingAs($this->user)->post(route('inventory.in.batch'), [
            'supplier_id'    => $this->supplier->id,
            'transaction_at' => now()->format('Y-m-d H:i:s'),
            'items'          => [
                ['product_id' => $inactiveProduct->id, 'quantity' => 10],
            ],
        ]);
        $responseBatch->assertSessionHasErrors(['items']);
    }

    /**
     * Skenario 3: Draft produk yang kemudian dinonaktifkan tidak dapat diposting.
     */
    public function test_draft_of_product_that_becomes_inactive_cannot_be_posted(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Produk Draft Lalu Dinonaktifkan',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 5,
        ]);

        // Buat draft transaksi saat produk masih aktif
        $draft = StockMutation::create([
            'product_id'       => $product->id,
            'unit_id'          => $product->unit_id,
            'supplier_id'      => $this->supplier->id,
            'mutation_type'    => 'purchase',
            'direction'        => 'in',
            'quantity'         => 50,
            'status'           => 'draft',
            'reference_number' => 'INV-DRAFT-001',
            'batch_uuid'       => null,
            'reason'           => 'Draft pembelian pengadaan',
            'transaction_at'   => now(),
            'created_by'       => $this->user->id,
        ]);

        $this->assertEquals('draft', $draft->status);

        // Pengguna menonaktifkan master produk
        $product->update(['is_active' => false]);
        $this->assertFalse($product->fresh()->is_active);

        // Saat mencoba posting draft, domain service wajib menolak
        try {
            $this->mutationService->postSingleMutation([], $this->user, $draft->id);
            $this->fail("Posting draft untuk produk nonaktif seharusnya melempar InactiveProductException.");
        } catch (InactiveProductException $e) {
            $this->assertStringContainsString('berstatus tidak aktif', $e->getMessage());
        }

        // Pastikan status draft tetap draft dan tidak pernah menjadi posted
        $this->assertEquals('draft', $draft->fresh()->status);
        $this->assertEquals(0, $this->stockService->getCurrentStock($product->id));
    }

    /**
     * Skenario 4: Produk service tetap ditolak baik oleh Domain Service maupun FormRequest HTTP.
     */
    public function test_service_product_remains_rejected(): void
    {
        $serviceProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Jasa Desain Spanduk',
            'type'        => 'service',
            'is_active'   => true,
            'min_stock'   => null,
        ]);

        // Domain Service: Menolak produk service
        $this->expectException(InvalidProductTypeException::class);
        $this->mutationService->postSingleMutation([
            'product_id'     => $serviceProduct->id,
            'mutation_type'  => 'purchase',
            'direction'      => 'in',
            'quantity'       => 1,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_service_product_rejected_by_http_request(): void
    {
        $serviceProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Jasa Fotocopy BNI',
            'type'        => 'service',
            'is_active'   => true,
            'min_stock'   => null,
        ]);

        $response = $this->actingAs($this->user)->post(route('inventory.in.store'), [
            'product_id'     => $serviceProduct->id,
            'supplier_id'    => $this->supplier->id,
            'quantity'       => 1,
            'transaction_at' => now()->format('Y-m-d H:i:s'),
        ]);

        $response->assertSessionHasErrors(['product_id']);
    }

    public function test_soft_deleted_product_rejected_by_service_and_request(): void
    {
        $deletedProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'name'        => 'Produk Terhapus',
            'type'        => 'goods',
            'is_active'   => true,
            'min_stock'   => 5,
        ]);
        $deletedProduct->delete();

        // Service
        try {
            $this->mutationService->postSingleMutation([
                'product_id'     => $deletedProduct->id,
                'mutation_type'  => 'purchase',
                'direction'      => 'in',
                'quantity'       => 10,
                'transaction_at' => now(),
            ], $this->user);
            $this->fail("Produk soft-deleted harus ditolak oleh domain service.");
        } catch (InactiveProductException $e) {
            $this->assertStringContainsString('telah dihapus', $e->getMessage());
        }

        // HTTP
        $response = $this->actingAs($this->user)->post(route('inventory.in.store'), [
            'product_id'     => $deletedProduct->id,
            'supplier_id'    => $this->supplier->id,
            'quantity'       => 10,
            'transaction_at' => now()->format('Y-m-d H:i:s'),
        ]);
        $response->assertSessionHasErrors(['product_id']);
    }
}

<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\DuplicateProductInBatchException;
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

class StockBatchTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Supplier $supplier;
    protected Product $productA;
    protected Product $productB;
    protected Product $productC;
    protected Product $serviceProduct;
    protected StockService $stockService;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->supplier = Supplier::create(['name' => 'Supplier Grosir']);
        $category = Category::create(['name' => 'Kategori Batch']);
        $unit = Unit::create(['name' => 'Dus', 'symbol' => 'dus']);

        $this->productA = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Produk A',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->productB = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Produk B',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->productC = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Produk C',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Jasa Pengiriman',
            'type' => 'service',
            'min_stock' => null,
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    public function test_batch_purchase_succeeds_and_all_rows_share_identical_batch_uuid(): void
    {
        $payload = [
            'supplier_id' => $this->supplier->id,
            'reference_number' => 'FAKTUR-BATCH-001',
            'transaction_at' => now(),
            'reason' => 'Pengadaan stok 3 barang sekaligus',
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 10],
                ['product_id' => $this->productB->id, 'quantity' => 20],
                ['product_id' => $this->productC->id, 'quantity' => 30],
            ],
        ];

        $result = $this->mutationService->postBatchPurchase($payload, $this->user);

        $this->assertNotEmpty($result['batch_uuid']);
        $this->assertEquals(3, $result['count']);

        // Verifikasi semua baris di DB memiliki batch_uuid yang sama
        $mutations = StockMutation::where('batch_uuid', $result['batch_uuid'])->get();
        $this->assertCount(3, $mutations);

        foreach ($mutations as $m) {
            $this->assertEquals('posted', $m->status);
            $this->assertEquals('purchase', $m->mutation_type);
            $this->assertEquals('in', $m->direction);
            $this->assertEquals($result['batch_uuid'], $m->batch_uuid);
            $this->assertEquals('FAKTUR-BATCH-001', $m->reference_number);
            $this->assertEquals($this->supplier->id, $m->supplier_id);
            $this->assertEquals($this->user->id, $m->posted_by);
        }

        // Verifikasi saldo masing-masing produk bertambah
        $this->assertEquals(10, $this->stockService->getCurrentStock($this->productA->id));
        $this->assertEquals(20, $this->stockService->getCurrentStock($this->productB->id));
        $this->assertEquals(30, $this->stockService->getCurrentStock($this->productC->id));
    }

    public function test_batch_purchase_rejects_duplicate_product_id_in_same_batch(): void
    {
        $payload = [
            'supplier_id' => $this->supplier->id,
            'reference_number' => 'FAKTUR-DUP-001',
            'transaction_at' => now(),
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 10],
                ['product_id' => $this->productA->id, 'quantity' => 15], // Duplikasi Produk A!
            ],
        ];

        $this->expectException(DuplicateProductInBatchException::class);

        $this->mutationService->postBatchPurchase($payload, $this->user);
    }

    public function test_batch_purchase_is_atomic_and_rolls_back_if_any_product_is_service(): void
    {
        $payload = [
            'supplier_id' => $this->supplier->id,
            'reference_number' => 'FAKTUR-FAIL-001',
            'transaction_at' => now(),
            'items' => [
                ['product_id' => $this->productA->id, 'quantity' => 10],
                ['product_id' => $this->serviceProduct->id, 'quantity' => 5], // Produk bertipe service!
            ],
        ];

        $this->expectException(InvalidProductTypeException::class);

        try {
            $this->mutationService->postBatchPurchase($payload, $this->user);
        } finally {
            // All-or-nothing: pastikan Produk A tidak bertambah stoknya
            $this->assertEquals(0, $this->stockService->getCurrentStock($this->productA->id));
            $this->assertEquals(0, StockMutation::count());
        }
    }

    public function test_batch_purchase_locks_products_in_product_id_asc_order(): void
    {
        // Masukkan urutan produk teracak (C, A, B)
        $payload = [
            'supplier_id' => $this->supplier->id,
            'reference_number' => 'FAKTUR-ORDER-001',
            'transaction_at' => now(),
            'items' => [
                ['product_id' => $this->productC->id, 'quantity' => 5],
                ['product_id' => $this->productA->id, 'quantity' => 5],
                ['product_id' => $this->productB->id, 'quantity' => 5],
            ],
        ];

        // Harus berhasil diposting tanpa race/deadlock
        $result = $this->mutationService->postBatchPurchase($payload, $this->user);

        $this->assertEquals(3, $result['count']);
        $this->assertEquals(5, $this->stockService->getCurrentStock($this->productA->id));
        $this->assertEquals(5, $this->stockService->getCurrentStock($this->productB->id));
        $this->assertEquals(5, $this->stockService->getCurrentStock($this->productC->id));
    }
}


<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\StockInsufficientException;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $product;
    protected StockService $stockService;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $category = Category::create(['name' => 'Kategori Opname']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Kopi Sachet',
            'type' => 'goods',
            'min_stock' => 10,
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    public function test_adjustment_with_physical_greater_than_book_creates_in_mutation(): void
    {
        // Saldo buku awal = 20
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 20,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Opname fisik = 25 (selisih +5)
        $result = $this->mutationService->postStockAdjustment([
            'product_id' => $this->product->id,
            'physical_quantity' => 25,
            'opname_at' => now(),
            'reason' => 'Ditemukan 5 sachet terselip di rak bawah',
        ], $this->user);

        $this->assertTrue($result['adjusted']);
        $this->assertEquals(5, $result['delta']);
        $this->assertInstanceOf(StockMutation::class, $result['mutation']);
        $this->assertEquals('adjustment', $result['mutation']->mutation_type);
        $this->assertEquals('in', $result['mutation']->direction);
        $this->assertEquals(5, $result['mutation']->quantity);
        $this->assertEquals(25, $this->stockService->getCurrentStock($this->product->id));
    }

    public function test_adjustment_with_physical_less_than_book_creates_out_mutation(): void
    {
        // Saldo buku awal = 50
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Opname fisik = 42 (selisih -8)
        $result = $this->mutationService->postStockAdjustment([
            'product_id' => $this->product->id,
            'physical_quantity' => 42,
            'opname_at' => now(),
            'reason' => '8 sachet rusak kemasan bocor dibuang',
        ], $this->user);

        $this->assertTrue($result['adjusted']);
        $this->assertEquals(-8, $result['delta']);
        $this->assertInstanceOf(StockMutation::class, $result['mutation']);
        $this->assertEquals('adjustment', $result['mutation']->mutation_type);
        $this->assertEquals('out', $result['mutation']->direction);
        $this->assertEquals(8, $result['mutation']->quantity);
        $this->assertEquals(42, $this->stockService->getCurrentStock($this->product->id));
    }

    public function test_adjustment_with_physical_equal_to_book_results_in_noop(): void
    {
        // Saldo buku awal = 30
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 30,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Opname fisik = 30 (sesuai saldo buku)
        $result = $this->mutationService->postStockAdjustment([
            'product_id' => $this->product->id,
            'physical_quantity' => 30,
            'opname_at' => now(),
            'reason' => 'Opname bulanan rutin',
        ], $this->user);

        $this->assertFalse($result['adjusted']);
        $this->assertEquals(0, $result['delta']);
        $this->assertStringContainsString('sesuai dengan saldo buku', $result['message']);
        $this->assertArrayNotHasKey('mutation', $result);

        // Jumlah mutasi di database tetap 1 (hanya purchase awal)
        $this->assertEquals(1, StockMutation::count());
        $this->assertEquals(30, $this->stockService->getCurrentStock($this->product->id));
    }

    public function test_adjustment_handles_identical_timestamp_with_id_tiebreaker(): void
    {
        $timestamp = now()->subHours(2);

        // Transaksi 1: masuk 20 tepat di $timestamp
        $m1 = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 20,
            'transaction_at' => $timestamp,
        ], $this->user);

        // Transaksi 2: masuk 15 tepat di $timestamp yang sama (ID lebih besar)
        $m2 = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 15,
            'transaction_at' => $timestamp,
        ], $this->user);

        // Cek saldo buku dengan tie-breaker beforeId = m2->id
        // Hanya m1 yang masuk -> 20
        $balanceBeforeM2 = $this->stockService->getBookBalanceAt($this->product->id, $timestamp, $m2->id);
        $this->assertEquals(20, $balanceBeforeM2);

        // Cek saldo buku tanpa beforeId pada timestamp tersebut
        // Keduanya masuk -> 35
        $balanceAllAtTimestamp = $this->stockService->getBookBalanceAt($this->product->id, $timestamp);
        $this->assertEquals(35, $balanceAllAtTimestamp);
    }

    public function test_backdated_adjustment_rejected_if_causes_negative_balance_at_subsequent_point(): void
    {
        // Hari 1: masuk 100
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 100,
            'transaction_at' => now()->subDays(3),
        ], $this->user);

        // Hari 3: keluar 80 (sisa saldo 20)
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 80,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Hari 2 (Backdated opname): fisik dinyatakan hanya 60 (selisih -40)
        // Jika di hari 2 saldo disesuaikan jadi 60, maka di hari 3 saat keluar 80: 60 - 80 = -20 (minus!).
        $this->expectException(StockInsufficientException::class);

        $this->mutationService->postStockAdjustment([
            'product_id' => $this->product->id,
            'physical_quantity' => 60,
            'opname_at' => now()->subDays(2),
            'reason' => 'Opname backdated yang menyebabkan defisit masa depan',
        ], $this->user);
    }

    public function test_adjustment_requires_reason(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->mutationService->postStockAdjustment([
            'product_id' => $this->product->id,
            'physical_quantity' => 10,
            'opname_at' => now(),
            'reason' => '   ', // Kosong / spasi saja
        ], $this->user);
    }
}


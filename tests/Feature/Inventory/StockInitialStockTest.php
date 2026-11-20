<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\CannotDeleteInitialStockDraftException;
use App\Exceptions\DuplicateInitialStockException;
use App\Exceptions\InvalidMutationDirectionException;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockInitialStockTest extends TestCase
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
        $category = Category::create(['name' => 'Kategori Saldo Awal']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Gula Pasir 1kg',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    public function test_initial_stock_can_be_posted_for_new_product(): void
    {
        $mutation = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 100,
            'transaction_at' => now(),
            'reason' => 'Inisialisasi stok awal sistem KoperasiOps',
        ], $this->user);

        $this->assertEquals('posted', $mutation->status);
        $this->assertEquals(100, $this->stockService->getCurrentStock($this->product->id));
    }

    public function test_draft_initial_stock_blocks_second_initial_stock_for_same_product(): void
    {
        // Buat draft initial stock
        StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 50,
            'status' => 'draft',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->expectException(DuplicateInitialStockException::class);

        // Coba buat initial stock kedua (saat ada draft)
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 30,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_posted_initial_stock_blocks_second_initial_stock_for_same_product(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now(),
        ], $this->user);

        $this->expectException(DuplicateInitialStockException::class);

        // Coba buat initial stock kedua
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 20,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_reversed_initial_stock_still_blocks_second_initial_stock_for_same_product(): void
    {
        // Buat dan post initial stock
        $initial = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => now()->subDay(),
        ], $this->user);

        // Balik (reverse) initial stock tersebut
        $this->mutationService->reverseTransaction(
            $initial->id,
            'Salah inisialisasi barang',
            $this->user
        );

        $initial->refresh();
        $this->assertEquals('reversed', $initial->status);

        $this->expectException(DuplicateInitialStockException::class);

        // Initial stock yang berstatus reversed TETAP memblokir pembuatan initial stock kedua
        // (Koreksi selanjutnya harus menggunakan modul Adjustment)
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 60,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_initial_stock_direction_must_be_in(): void
    {
        $this->expectException(InvalidMutationDirectionException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'initial_stock',
            'direction' => 'out', // Invalid! Initial stock must be 'in'
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_initial_stock_draft_cannot_be_deleted(): void
    {
        $draft = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 10,
            'status' => 'draft',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->expectException(CannotDeleteInitialStockDraftException::class);
        $draft->delete();
    }
}


<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\InvalidMutationDirectionException;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class StockConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Product $product;
    protected Unit $unit;
    protected StockService $stockService;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $category = Category::create(['name' => 'Kategori Konsistensi']);
        $this->unit = Unit::create(['name' => 'Galon', 'symbol' => 'gln']);

        $this->product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Air Galon 19L',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->stockService = app(StockService::class);
        $this->mutationService = app(StockMutationService::class);
    }

    public function test_mutation_unit_id_automatically_follows_product_unit_id(): void
    {
        $mutation = $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 20,
            'transaction_at' => now(),
        ], $this->user);

        $this->assertEquals($this->unit->id, $mutation->unit_id);
    }

    public function test_purchase_with_direction_out_is_rejected(): void
    {
        $this->expectException(InvalidMutationDirectionException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'out', // Invalid! Purchase must be 'in'
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_internal_use_with_direction_in_is_rejected(): void
    {
        $this->expectException(InvalidMutationDirectionException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'internal_use',
            'direction' => 'in', // Invalid! Internal use must be 'out'
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_donation_with_direction_in_is_rejected(): void
    {
        $this->expectException(InvalidMutationDirectionException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'donation',
            'direction' => 'in', // Invalid! Donation must be 'out'
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_zero_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 0,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_negative_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => -5,
            'transaction_at' => now(),
        ], $this->user);
    }

    public function test_pure_integer_arithmetic_balance_calculation_with_large_numbers(): void
    {
        // Masuk 1.000.000
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 1000000,
            'transaction_at' => now()->subHour(),
        ], $this->user);

        // Keluar 350.000
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 350000,
            'transaction_at' => now(),
        ], $this->user);

        $balance = $this->stockService->getCurrentStock($this->product->id);
        $this->assertIsInt($balance);
        $this->assertSame(650000, $balance);
    }

    public function test_stock_service_get_current_stock_and_get_book_balance_at(): void
    {
        $t1 = now()->subDays(3);
        $t2 = now()->subDays(2);
        $t3 = now()->subDay();

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 100,
            'transaction_at' => $t1,
        ], $this->user);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 30,
            'transaction_at' => $t2,
        ], $this->user);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'transaction_at' => $t3,
        ], $this->user);

        // Saldo saat t1: 100
        $this->assertEquals(100, $this->stockService->getBookBalanceAt($this->product->id, $t1));
        // Saldo saat t2: 100 - 30 = 70
        $this->assertEquals(70, $this->stockService->getBookBalanceAt($this->product->id, $t2));
        // Saldo saat t3: 70 + 50 = 120
        $this->assertEquals(120, $this->stockService->getBookBalanceAt($this->product->id, $t3));
        // Saldo saat ini: 120
        $this->assertEquals(120, $this->stockService->getCurrentStock($this->product->id));
    }

    public function test_stock_service_calculate_running_balance_step_by_step(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 40,
            'transaction_at' => now()->subHours(2),
        ], $this->user);

        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 15,
            'transaction_at' => now()->subHour(),
        ], $this->user);

        $steps = $this->stockService->calculateRunningBalance($this->product->id);

        $this->assertCount(2, $steps);
        $this->assertEquals(40, $steps[0]['running_balance']);
        $this->assertEquals(25, $steps[1]['running_balance']);
    }
}


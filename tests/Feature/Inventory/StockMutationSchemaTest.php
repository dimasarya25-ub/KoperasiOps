<?php

namespace Tests\Feature\Inventory;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockMutationSchemaTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Category $category;
    protected Unit $unit;
    protected Product $product;
    protected Supplier $supplier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::create(['name' => 'Bahan Pokok']);
        $this->unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $this->product = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Beras Ramos 5kg',
            'type' => 'goods',
            'min_stock' => 10,
        ]);
        $this->supplier = Supplier::create([
            'name' => 'PT Sumber Makmur',
            'contact_person' => 'Budi Santoso',
            'phone' => '081234567890',
        ]);
    }

    public function test_stock_mutations_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('stock_mutations'));
    }

    public function test_stock_mutations_has_all_mandatory_columns(): void
    {
        $expectedColumns = [
            'id',
            'product_id',
            'unit_id',
            'supplier_id',
            'mutation_type',
            'direction',
            'quantity',
            'status',
            'reference_number',
            'batch_uuid',
            'reason',
            'notes',
            'transaction_at',
            'posted_at',
            'posted_by',
            'reversal_of_id',
            'created_by',
            'created_at',
            'updated_at',
        ];

        foreach ($expectedColumns as $column) {
            $this->assertTrue(
                Schema::hasColumn('stock_mutations', $column),
                "Column {$column} does not exist on stock_mutations table."
            );
        }
    }

    public function test_stock_mutations_does_not_have_running_balance_column(): void
    {
        $this->assertFalse(
            Schema::hasColumn('stock_mutations', 'running_balance'),
            'Running balance column must not exist in stock_mutations (pure ledger design).'
        );
    }

    public function test_stock_mutation_can_be_created_and_relations_work(): void
    {
        $mutation = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'supplier_id' => $this->supplier->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 50,
            'status' => 'draft',
            'reference_number' => 'PO-2026-001',
            'reason' => 'Pengadaan stok bulanan',
            'notes' => 'Barang tiba dalam kondisi baik',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->assertDatabaseHas('stock_mutations', [
            'id' => $mutation->id,
            'product_id' => $this->product->id,
            'unit_id' => $this->unit->id,
            'quantity' => 50,
            'direction' => 'in',
            'status' => 'draft',
        ]);

        $this->assertInstanceOf(Product::class, $mutation->product);
        $this->assertEquals($this->product->id, $mutation->product->id);

        $this->assertInstanceOf(Unit::class, $mutation->unit);
        $this->assertEquals($this->unit->id, $mutation->unit->id);

        $this->assertInstanceOf(Supplier::class, $mutation->supplier);
        $this->assertEquals($this->supplier->id, $mutation->supplier->id);

        $this->assertInstanceOf(User::class, $mutation->creator);
        $this->assertEquals($this->user->id, $mutation->creator->id);
    }

    public function test_supplier_is_nullable(): void
    {
        $mutation = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'supplier_id' => null,
            'mutation_type' => 'internal_use',
            'direction' => 'out',
            'quantity' => 5,
            'status' => 'posted',
            'reason' => 'Pemakaian operasional kantor',
            'transaction_at' => now(),
            'posted_at' => now(),
            'posted_by' => $this->user->id,
            'created_by' => $this->user->id,
        ]);

        $this->assertNull($mutation->supplier_id);
        $this->assertNull($mutation->supplier);
        $this->assertInstanceOf(User::class, $mutation->poster);
        $this->assertEquals($this->user->id, $mutation->poster->id);
    }

    public function test_reversal_of_id_is_nullable_and_unique(): void
    {
        $original = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 20,
            'status' => 'posted',
            'transaction_at' => now()->subDay(),
            'created_by' => $this->user->id,
        ]);

        $reversal = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'reversal',
            'direction' => 'out',
            'quantity' => 20,
            'status' => 'posted',
            'reversal_of_id' => $original->id,
            'reason' => 'Koreksi salah input faktur',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->assertEquals($original->id, $reversal->reversalOf->id);
        $this->assertEquals($reversal->id, $original->reversal->id);

        // Attempting a second reversal for the same original must fail unique constraint
        $this->expectException(QueryException::class);
        StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'reversal',
            'direction' => 'out',
            'quantity' => 20,
            'status' => 'posted',
            'reversal_of_id' => $original->id,
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);
    }

    public function test_related_models_have_stock_mutations_relations(): void
    {
        $mutation = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'supplier_id' => $this->supplier->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 15,
            'status' => 'posted',
            'transaction_at' => now(),
            'posted_at' => now(),
            'posted_by' => $this->user->id,
            'created_by' => $this->user->id,
        ]);

        // Product::stockMutations()
        $this->assertTrue($this->product->stockMutations()->where('id', $mutation->id)->exists());

        // Unit::stockMutations()
        $this->assertTrue($this->unit->stockMutations()->where('id', $mutation->id)->exists());

        // Supplier::stockMutations()
        $this->assertTrue($this->supplier->stockMutations()->where('id', $mutation->id)->exists());

        // User::createdStockMutations()
        $this->assertTrue($this->user->createdStockMutations()->where('id', $mutation->id)->exists());

        // User::postedStockMutations()
        $this->assertTrue($this->user->postedStockMutations()->where('id', $mutation->id)->exists());
    }

    public function test_stock_mutation_casts_attributes_correctly(): void
    {
        $mutation = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => '100', // string input
            'status' => 'posted',
            'transaction_at' => '2026-11-19 14:00:00',
            'posted_at' => '2026-11-19 14:05:00',
            'created_by' => $this->user->id,
        ]);

        $this->assertIsInt($mutation->quantity);
        $this->assertSame(100, $mutation->quantity);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $mutation->transaction_at);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $mutation->posted_at);
    }

    public function test_stock_mutation_scopes_work(): void
    {
        StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 10,
            'status' => 'draft',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 25,
            'status' => 'posted',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $orig = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 5,
            'status' => 'reversed',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->assertEquals(1, StockMutation::draft()->count());
        $this->assertEquals(1, StockMutation::posted()->count());
        $this->assertEquals(1, StockMutation::reversed()->count());
    }
}


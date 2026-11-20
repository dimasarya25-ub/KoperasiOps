<?php

namespace Tests\Feature\Inventory;

use App\Exceptions\CannotChangeProductUnitException;
use App\Exceptions\CannotDeleteInitialStockDraftException;
use App\Exceptions\CannotDeleteProductWithMutationsException;
use App\Exceptions\CannotDeleteSupplierWithMutationsException;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMutation;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockMutationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockMasterGuardTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Category $category;
    protected Unit $unitPcs;
    protected Unit $unitDus;
    protected Product $product;
    protected Supplier $supplier;
    protected StockMutationService $mutationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->category = Category::create(['name' => 'Kategori Utama']);
        $this->unitPcs = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        $this->unitDus = Unit::create(['name' => 'Dus', 'symbol' => 'dus']);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unitPcs->id,
            'name' => 'Minyak Goreng 1L',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->supplier = Supplier::create([
            'name' => 'Distributor Sembako',
        ]);

        $this->mutationService = app(StockMutationService::class);
    }

    public function test_product_with_stock_mutations_cannot_be_soft_deleted_via_model(): void
    {
        // Buat mutasi untuk produk
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 20,
            'transaction_at' => now(),
        ], $this->user);

        $this->assertFalse($this->product->canBeDeleted());

        $this->expectException(CannotDeleteProductWithMutationsException::class);
        $this->product->delete();
    }

    public function test_product_with_stock_mutations_cannot_be_soft_deleted_via_controller(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 20,
            'transaction_at' => now(),
        ], $this->user);

        $response = $this->actingAs($this->user)
            ->delete(route('master.products.destroy', $this->product));

        $response->assertRedirect(route('master.products.index'));
        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted('products', ['id' => $this->product->id]);
    }

    public function test_product_without_mutations_can_be_soft_deleted(): void
    {
        $newProduct = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unitPcs->id,
            'name' => 'Produk Tanpa Mutasi',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        $this->assertTrue($newProduct->canBeDeleted());

        $response = $this->actingAs($this->user)
            ->delete(route('master.products.destroy', $newProduct));

        $response->assertRedirect(route('master.products.index'));
        $this->assertSoftDeleted('products', ['id' => $newProduct->id]);
    }

    public function test_supplier_with_stock_mutations_cannot_be_soft_deleted_via_model(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'supplier_id' => $this->supplier->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 15,
            'transaction_at' => now(),
        ], $this->user);

        $this->assertFalse($this->supplier->canBeDeleted());

        $this->expectException(CannotDeleteSupplierWithMutationsException::class);
        $this->supplier->delete();
    }

    public function test_supplier_with_stock_mutations_cannot_be_soft_deleted_via_controller(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'supplier_id' => $this->supplier->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 15,
            'transaction_at' => now(),
        ], $this->user);

        $response = $this->actingAs($this->user)
            ->delete(route('master.suppliers.destroy', $this->supplier));

        $response->assertRedirect(route('master.suppliers.index'));
        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted('suppliers', ['id' => $this->supplier->id]);
    }

    public function test_product_base_unit_cannot_be_changed_after_having_stock_mutations_via_model(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);

        $this->expectException(CannotChangeProductUnitException::class);

        // Coba ganti unit_id dari Pcs ke Dus
        $this->product->unit_id = $this->unitDus->id;
        $this->product->save();
    }

    public function test_product_base_unit_cannot_be_changed_after_having_stock_mutations_via_request(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);

        $response = $this->actingAs($this->user)
            ->put(route('master.products.update', $this->product), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unitDus->id, // Mencoba ubah unit
                'name' => $this->product->name,
                'type' => 'goods',
                'min_stock' => 5,
            ]);

        $response->assertSessionHasErrors(['unit_id']);
        $this->product->refresh();
        $this->assertEquals($this->unitPcs->id, $this->product->unit_id);
    }

    public function test_product_other_attributes_can_still_be_updated_when_mutations_exist(): void
    {
        $this->mutationService->postSingleMutation([
            'product_id' => $this->product->id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 10,
            'transaction_at' => now(),
        ], $this->user);

        $response = $this->actingAs($this->user)
            ->put(route('master.products.update', $this->product), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unitPcs->id, // Unit tetap sama
                'name' => 'Minyak Goreng 1L Kemasan Baru',
                'type' => 'goods',
                'min_stock' => 15, // Update min_stock
            ]);

        $response->assertRedirect(route('master.products.index'));
        $this->product->refresh();
        $this->assertEquals('Minyak Goreng 1L Kemasan Baru', $this->product->name);
        $this->assertEquals(15, $this->product->min_stock);
    }

    public function test_draft_initial_stock_cannot_be_deleted(): void
    {
        $draftInitial = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'initial_stock',
            'direction' => 'in',
            'quantity' => 50,
            'status' => 'draft',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $this->expectException(CannotDeleteInitialStockDraftException::class);
        $draftInitial->delete();
    }

    public function test_regular_draft_can_be_deleted(): void
    {
        $draftPurchase = StockMutation::create([
            'product_id' => $this->product->id,
            'unit_id' => $this->product->unit_id,
            'mutation_type' => 'purchase',
            'direction' => 'in',
            'quantity' => 30,
            'status' => 'draft',
            'transaction_at' => now(),
            'created_by' => $this->user->id,
        ]);

        $id = $draftPurchase->id;
        $draftPurchase->delete();

        $this->assertDatabaseMissing('stock_mutations', ['id' => $id]);
    }
}


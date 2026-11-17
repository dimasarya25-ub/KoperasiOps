<?php

namespace Tests\Feature\Master;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected Category $category;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = User::factory()->create();
        $this->category = Category::create(['name' => 'Minuman']);
        $this->unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
    }

    public function test_guest_cannot_access_products(): void
    {
        $response = $this->get(route('master.products.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_view_product_list(): void
    {
        Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Teh Kotak 200ml',
            'type' => 'goods',
            'min_stock' => 20,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.products.index'));

        $response->assertStatus(200);
        $response->assertSee('Teh Kotak 200ml');
        $response->assertSee('Barang Fisik');
    }

    public function test_bendahara_can_create_goods_product_with_min_stock(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'code' => 'PRD-AQUA-GLN',
                'name' => 'Aqua Galon 19L',
                'type' => 'goods',
                'min_stock' => '10',
                'description' => 'Air mineral galon',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.products.index'));
        $this->assertDatabaseHas('products', [
            'code' => 'PRD-AQUA-GLN',
            'name' => 'Aqua Galon 19L',
            'type' => 'goods',
            'min_stock' => 10,
        ]);
    }

    public function test_creating_service_product_forces_min_stock_to_null(): void
    {
        $serviceCategory = Category::create(['name' => 'Jasa Layanan']);
        $sheetUnit = Unit::create(['name' => 'Lembar', 'symbol' => 'lbr']);

        // Even if a number is passed for min_stock on a service item, it MUST become null
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => $serviceCategory->id,
                'unit_id' => $sheetUnit->id,
                'code' => 'JSA-FCOPY',
                'name' => 'Jasa Fotocopy A4',
                'type' => 'service',
                'min_stock' => '50',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.products.index'));

        $product = Product::where('code', 'JSA-FCOPY')->first();
        $this->assertNotNull($product);
        $this->assertEquals('service', $product->type);
        $this->assertNull($product->min_stock);
        $this->assertTrue($product->isService());
        $this->assertFalse($product->isGoods());
    }

    public function test_goods_product_requires_min_stock(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'name' => 'Kopi Sachet',
                'type' => 'goods',
                'min_stock' => '', // missing
            ]);

        $response->assertSessionHasErrors(['min_stock']);
    }

    public function test_product_validation_requires_valid_foreign_keys(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => 9999, // non-existent
                'unit_id' => 9999,     // non-existent
                'name' => 'Barang Palsu',
                'type' => 'goods',
                'min_stock' => 5,
            ]);

        $response->assertSessionHasErrors(['category_id', 'unit_id']);
    }

    public function test_bendahara_can_update_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Le Minerale 600ml',
            'type' => 'goods',
            'min_stock' => 15,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->put(route('master.products.update', $product), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'name' => 'Le Minerale 600ml (Kemasan Baru)',
                'type' => 'goods',
                'min_stock' => '25',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Le Minerale 600ml (Kemasan Baru)',
            'min_stock' => 25,
        ]);
    }

    public function test_bendahara_can_soft_delete_and_restore_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Produk Akan Dihapus',
            'type' => 'goods',
            'min_stock' => 0,
        ]);

        $deleteResponse = $this->actingAs($this->bendahara)
            ->delete(route('master.products.destroy', $product));

        $deleteResponse->assertRedirect(route('master.products.index'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $restoreResponse = $this->actingAs($this->bendahara)
            ->post(route('master.products.restore', $product->id));

        $restoreResponse->assertRedirect(route('master.products.trash'));
        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
    }
}


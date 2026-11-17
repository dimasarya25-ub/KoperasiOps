<?php

namespace Tests\Feature\Master;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = User::factory()->create();
    }

    public function test_guest_cannot_access_categories(): void
    {
        $response = $this->get(route('master.categories.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_view_category_list(): void
    {
        Category::create(['name' => 'Minuman']);

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.categories.index'));

        $response->assertStatus(200);
        $response->assertSee('Minuman');
        $response->assertSee('Kategori Produk');
    }

    public function test_bendahara_can_create_category(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.categories.store'), [
                'code' => 'CAT-ATK',
                'name' => 'Alat Tulis Kantor',
                'description' => 'Kategori ATK',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.categories.index'));
        $this->assertDatabaseHas('categories', [
            'code' => 'CAT-ATK',
            'name' => 'Alat Tulis Kantor',
        ]);
    }

    public function test_category_validation_requires_name_and_unique_code(): void
    {
        Category::create(['code' => 'CAT-MNM', 'name' => 'Minuman']);

        $response = $this->actingAs($this->bendahara)
            ->post(route('master.categories.store'), [
                'code' => 'CAT-MNM',
                'name' => 'Minuman',
            ]);

        $response->assertSessionHasErrors(['code', 'name']);
    }

    public function test_bendahara_can_update_category(): void
    {
        $category = Category::create(['name' => 'Minuman Lama']);

        $response = $this->actingAs($this->bendahara)
            ->put(route('master.categories.update', $category), [
                'name' => 'Minuman Baru',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.categories.index'));
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Minuman Baru',
        ]);
    }

    public function test_bendahara_can_soft_delete_unused_category(): void
    {
        $category = Category::create(['name' => 'Kategori Kosong']);

        $response = $this->actingAs($this->bendahara)
            ->delete(route('master.categories.destroy', $category));

        $response->assertRedirect(route('master.categories.index'));
        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_deletion_guard_prevents_deleting_category_with_related_products_including_soft_deleted(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $unit = Unit::create(['name' => 'Pcs']);

        $product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Aqua Botol',
            'type' => 'goods',
            'min_stock' => 5,
        ]);

        // Attempt deletion when product is active
        $response = $this->actingAs($this->bendahara)
            ->delete(route('master.categories.destroy', $category));

        $response->assertRedirect(route('master.categories.index'));
        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted('categories', ['id' => $category->id]);

        // Soft delete the product, then attempt deletion of category again
        $product->delete();
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $response2 = $this->actingAs($this->bendahara)
            ->delete(route('master.categories.destroy', $category));

        $response2->assertRedirect(route('master.categories.index'));
        $response2->assertSessionHas('error');
        $this->assertNotSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_bendahara_can_view_trash_and_restore_category(): void
    {
        $category = Category::create(['name' => 'Kategori Terhapus']);
        $category->delete();

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.categories.trash'));

        $response->assertStatus(200);
        $response->assertSee('Kategori Terhapus');

        $restoreResponse = $this->actingAs($this->bendahara)
            ->post(route('master.categories.restore', $category->id));

        $restoreResponse->assertRedirect(route('master.categories.trash'));
        $this->assertNotSoftDeleted('categories', ['id' => $category->id]);
    }
}


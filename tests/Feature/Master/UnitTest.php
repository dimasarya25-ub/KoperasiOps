<?php

namespace Tests\Feature\Master;

use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UnitTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = User::factory()->create();
    }

    public function test_guest_cannot_access_units(): void
    {
        $response = $this->get(route('master.units.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_view_unit_list(): void
    {
        Unit::create(['name' => 'Galon', 'symbol' => 'gln']);

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.units.index'));

        $response->assertStatus(200);
        $response->assertSee('Galon');
        $response->assertSee('gln');
    }

    public function test_bendahara_can_create_unit(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.units.store'), [
                'name' => 'Dus',
                'symbol' => 'dus',
                'description' => 'Satuan kardus',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.units.index'));
        $this->assertDatabaseHas('units', [
            'name' => 'Dus',
            'symbol' => 'dus',
        ]);
    }

    public function test_unit_validation_requires_name_and_prevents_duplicate(): void
    {
        Unit::create(['name' => 'Pcs']);

        $response = $this->actingAs($this->bendahara)
            ->post(route('master.units.store'), [
                'name' => 'Pcs',
            ]);

        $response->assertSessionHasErrors(['name']);
    }

    public function test_bendahara_can_update_unit(): void
    {
        $unit = Unit::create(['name' => 'Kotak']);

        $response = $this->actingAs($this->bendahara)
            ->put(route('master.units.update', $unit), [
                'name' => 'Box',
                'symbol' => 'box',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.units.index'));
        $this->assertDatabaseHas('units', [
            'id' => $unit->id,
            'name' => 'Box',
        ]);
    }

    public function test_deletion_guard_prevents_deleting_unit_in_use_including_soft_deleted(): void
    {
        $category = Category::create(['name' => 'Minuman']);
        $unit = Unit::create(['name' => 'Pcs']);

        $product = Product::create([
            'category_id' => $category->id,
            'unit_id' => $unit->id,
            'name' => 'Pulpy Orange',
            'type' => 'goods',
            'min_stock' => 10,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->delete(route('master.units.destroy', $unit));

        $response->assertRedirect(route('master.units.index'));
        $response->assertSessionHas('error');
        $this->assertNotSoftDeleted('units', ['id' => $unit->id]);

        // Soft delete product, deletion must still be prevented
        $product->delete();
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $response2 = $this->actingAs($this->bendahara)
            ->delete(route('master.units.destroy', $unit));

        $response2->assertRedirect(route('master.units.index'));
        $response2->assertSessionHas('error');
        $this->assertNotSoftDeleted('units', ['id' => $unit->id]);
    }

    public function test_bendahara_can_view_trash_and_restore_unit(): void
    {
        $unit = Unit::create(['name' => 'Satuan Usang']);
        $unit->delete();

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.units.trash'));

        $response->assertStatus(200);
        $response->assertSee('Satuan Usang');

        $restoreResponse = $this->actingAs($this->bendahara)
            ->post(route('master.units.restore', $unit->id));

        $restoreResponse->assertRedirect(route('master.units.trash'));
        $this->assertNotSoftDeleted('units', ['id' => $unit->id]);
    }
}


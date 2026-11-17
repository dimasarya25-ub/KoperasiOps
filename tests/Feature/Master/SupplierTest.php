<?php

namespace Tests\Feature\Master;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SupplierTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = User::factory()->create();
    }

    public function test_guest_cannot_access_suppliers(): void
    {
        $response = $this->get(route('master.suppliers.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_view_supplier_list(): void
    {
        Supplier::create(['name' => 'Distributor Air Minum']);

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.suppliers.index'));

        $response->assertStatus(200);
        $response->assertSee('Distributor Air Minum');
    }

    public function test_bendahara_can_create_supplier(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.suppliers.store'), [
                'code' => 'SUP-001',
                'name' => 'Toko ATK Jaya',
                'contact_person' => 'Bpk. Budi',
                'phone' => '081234567890',
                'address' => 'Jl. Pahlawan No. 45',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.suppliers.index'));
        $this->assertDatabaseHas('suppliers', [
            'code' => 'SUP-001',
            'name' => 'Toko ATK Jaya',
        ]);
    }

    public function test_supplier_validation_requires_name_and_unique_code(): void
    {
        Supplier::create(['code' => 'SUP-001', 'name' => 'Supplier 1']);

        $response = $this->actingAs($this->bendahara)
            ->post(route('master.suppliers.store'), [
                'code' => 'SUP-001',
                'name' => '',
            ]);

        $response->assertSessionHasErrors(['code', 'name']);
    }

    public function test_bendahara_can_soft_delete_and_restore_supplier(): void
    {
        $supplier = Supplier::create(['name' => 'Supplier Lama']);

        $deleteResponse = $this->actingAs($this->bendahara)
            ->delete(route('master.suppliers.destroy', $supplier));

        $deleteResponse->assertRedirect(route('master.suppliers.index'));
        $this->assertSoftDeleted('suppliers', ['id' => $supplier->id]);

        $restoreResponse = $this->actingAs($this->bendahara)
            ->post(route('master.suppliers.restore', $supplier->id));

        $restoreResponse->assertRedirect(route('master.suppliers.trash'));
        $this->assertNotSoftDeleted('suppliers', ['id' => $supplier->id]);
    }
}


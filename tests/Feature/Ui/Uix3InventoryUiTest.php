<?php

namespace Tests\Feature\Ui;

use App\Models\Category;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Uix3InventoryUiTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create([
            'name'  => 'Bendahara UIX3',
            'email' => 'bendahara.uix3@koperasiops.local',
        ]);
    }

    public function test_inventory_pages_render_prerequisite_empty_states_when_master_data_is_missing(): void
    {
        foreach ([
            'inventory.overview',
            'inventory.initial-stock.create',
            'inventory.in.create',
            'inventory.out.create',
            'inventory.adjustment.create',
        ] as $routeName) {
            $res = $this->actingAs($this->bendahara)->get(route($routeName));
            $res->assertOk()
                ->assertSee('data-empty-state="prerequisite"', false);
        }

        // Tidak merender tombol submit form ketika prasyarat belum terpenuhi
        $this->actingAs($this->bendahara)->get(route('inventory.out.create'))
            ->assertDontSee('id="btnSubmitOut"', false);
        $this->actingAs($this->bendahara)->get(route('inventory.adjustment.create'))
            ->assertDontSee('id="btnSubmitAdj"', false);
        $this->actingAs($this->bendahara)->get(route('inventory.in.create'))
            ->assertDontSee('id="btnSingleSubmit"', false);

        // Jika barang ada tetapi supplier kosong, Stock In tetap menampilkan prasyarat supplier
        $category = Category::create(['name' => 'ATK']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'name'        => 'Pulpen Gel',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $this->actingAs($this->bendahara)->get(route('inventory.in.create'))
            ->assertOk()
            ->assertSee('data-empty-state="prerequisite"', false)
            ->assertSee('Belum Ada Supplier Rekanan Aktif');
    }

    public function test_stock_adjustment_has_no_raw_latex_and_uses_confirm_modal(): void
    {
        $category = Category::create(['name' => 'Konsumsi']);
        $unit = Unit::create(['name' => 'Dus', 'symbol' => 'dus']);
        Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'KSM-01',
            'name'        => 'Air Mineral Dus',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        $response = $this->actingAs($this->bendahara)->get(route('inventory.adjustment.create'));

        $response->assertOk()
            ->assertSee('Cara Kerja Perhitungan Selisih Stok Opname')
            ->assertSee('Selisih Stok = Jumlah Hitung Fisik')
            ->assertSee('KoperasiConfirm.open', false)
            ->assertDontSee('\Delta', false)
            ->assertDontSee('\text', false)
            ->assertDontSee('$\Delta', false);
    }

    public function test_stock_in_out_and_history_states_avoid_native_confirm_and_distinguish_filters(): void
    {
        $category = Category::create(['name' => 'ATK']);
        $unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);
        Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'ATK-01',
            'name'        => 'Kertas A4',
            'type'        => 'goods',
            'min_stock'   => 3,
            'is_active'   => true,
        ]);
        Supplier::create(['name' => 'PT Kertas Jaya', 'is_active' => true]);

        // Stock In tidak memakai browser confirm() native
        $this->actingAs($this->bendahara)->get(route('inventory.in.create'))
            ->assertOk()
            ->assertSee('KoperasiConfirm.open', false)
            ->assertDontSee('confirm(confirmMsg)', false);

        // Stock Out menyediakan panel informasi stok tersedia
        $this->actingAs($this->bendahara)->get(route('inventory.out.create'))
            ->assertOk()
            ->assertSee('Stok Tersedia')
            ->assertSee('id="meta-stock"', false);

        // Overview filtered empty state
        $this->actingAs($this->bendahara)->get(route('inventory.overview', ['q' => 'TIDAK-ADA-999']))
            ->assertOk()
            ->assertSee('data-empty-state="filtered"', false);

        // History empty vs filtered state
        $this->actingAs($this->bendahara)->get(route('inventory.history.index'))
            ->assertOk()
            ->assertSee('data-empty-state="empty"', false);

        $this->actingAs($this->bendahara)->get(route('inventory.history.index', ['mutation_type' => 'purchase']))
            ->assertOk()
            ->assertSee('data-empty-state="filtered"', false);
    }
}


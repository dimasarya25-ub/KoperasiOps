<?php

namespace Tests\Feature\Ui;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleCancellationService;
use App\Services\SaleDraftService;
use App\Services\SalePostingService;
use App\Services\StockMutationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Uix4SalesUiTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create([
            'name'  => 'Bendahara UIX4',
            'email' => 'bendahara.uix4@koperasiops.local',
        ]);
    }

    public function test_sales_create_renders_prerequisite_empty_states_when_master_data_is_missing(): void
    {
        // 1. Kedua master (Cabang dan Produk) kosong
        $this->actingAs($this->bendahara)->get(route('sales.create'))
            ->assertOk()
            ->assertSee('data-empty-state="prerequisite"', false)
            ->assertSee('Cabang BNI &amp; Produk Aktif Belum Tersedia', false)
            ->assertDontSee('id="btnSubmitDraft"', false);

        // 2. Cabang ada tetapi Produk kosong
        $branch = Branch::create(['code' => 'BNI-01', 'name' => 'KCU Tulungagung', 'is_active' => true]);
        WorkUnit::create(['branch_id' => $branch->id, 'code' => 'UK-01', 'name' => 'Umum', 'is_active' => true]);

        $this->actingAs($this->bendahara)->get(route('sales.create'))
            ->assertOk()
            ->assertSee('data-empty-state="prerequisite"', false)
            ->assertSee('Produk atau Layanan Aktif Belum Tersedia')
            ->assertDontSee('id="btnSubmitDraft"', false);

        // 3. Cabang dinonaktifkan sementara Produk ada
        $branch->update(['is_active' => false]);
        $category = Category::create(['name' => 'ATK']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'ATK-01',
            'name'        => 'Kertas A4',
            'type'        => 'goods',
            'min_stock'   => 1,
            'is_active'   => true,
        ]);

        $this->actingAs($this->bendahara)->get(route('sales.create'))
            ->assertOk()
            ->assertSee('data-empty-state="prerequisite"', false)
            ->assertSee('Cabang BNI Aktif Belum Tersedia')
            ->assertDontSee('id="btnSubmitDraft"', false);

        // 4. Prasyarat lengkap -> Form Create tampil normal
        $branch->update(['is_active' => true]);

        $this->actingAs($this->bendahara)->get(route('sales.create'))
            ->assertOk()
            ->assertDontSee('data-empty-state="prerequisite"', false)
            ->assertSee('id="createDraftForm"', false)
            ->assertSee('id="btnSubmitDraft"', false);
    }

    public function test_sales_index_differentiates_empty_and_filtered_states(): void
    {
        $this->actingAs($this->bendahara)->get(route('sales.index'))
            ->assertOk()
            ->assertSee('data-empty-state="empty"', false)
            ->assertSee('Belum ada transaksi Bon tercatat');

        $this->actingAs($this->bendahara)->get(route('sales.index', ['sale_number' => 'BON-TIDAK-ADA']))
            ->assertOk()
            ->assertSee('data-empty-state="filtered"', false)
            ->assertSee('Tidak ada transaksi Bon yang cocok')
            ->assertSee('Reset Filter');
    }

    public function test_sales_show_displays_contextual_actions_and_consequences_per_status(): void
    {
        $branch = Branch::create(['code' => 'BNI-02', 'name' => 'KCU Kediri', 'is_active' => true]);
        $unitWork = WorkUnit::create(['branch_id' => $branch->id, 'code' => 'UK-02', 'name' => 'Frontliner', 'is_active' => true]);
        $category = Category::create(['name' => 'ATK']);
        $unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);
        $product = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'ATK-HVS',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        app(StockMutationService::class)->postSingleMutation([
            'product_id'       => $product->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 20,
            'reference_number' => 'INIT-UIX4',
            'transaction_at'   => '2026-11-01 08:00:00',
        ], $this->bendahara);

        $draftService = app(SaleDraftService::class);
        $postingService = app(SalePostingService::class);
        $cancellationService = app(SaleCancellationService::class);

        $sale = $draftService->createDraft([
            'transaction_date' => '2026-11-26',
            'branch_id'        => $branch->id,
            'work_unit_id'     => $unitWork->id,
            'pic_name'         => 'Rina Bendahara',
            'items'            => [
                [
                    'product_id'        => $product->id,
                    'quantity'          => 2,
                    'selling_price'     => '50000.00',
                    'cooperative_price' => '45000.00',
                ],
            ],
        ], $this->bendahara);

        // 1. Draft state
        $this->actingAs($this->bendahara)->get(route('sales.show', $sale->id))
            ->assertOk()
            ->assertSee('Status Draft — Transaksi Belum Dibukukan')
            ->assertSee('id="postSaleModal"', false)
            ->assertSee('id="deleteDraftModal"', false)
            ->assertSee('penagihan (billing)', false)
            ->assertDontSee('id="cancelSaleModal"', false);

        // 2. Posted state
        $posted = $postingService->postSale($sale->id, [
            'transaction_at' => '2026-11-26 10:15:00',
        ], $this->bendahara);

        $this->actingAs($this->bendahara)->get(route('sales.show', $posted->id))
            ->assertOk()
            ->assertSee($posted->sale_number)
            ->assertSee('id="cancelSaleModal"', false)
            ->assertDontSee('id="postSaleModal"', false)
            ->assertDontSee('id="deleteDraftModal"', false);

        // 3. Cancelled state
        $cancellationService->cancelSale($posted->id, 'Revisi pesanan unit kerja', $this->bendahara);

        $this->actingAs($this->bendahara)->get(route('sales.show', $posted->id))
            ->assertOk()
            ->assertSee('Bon Dibatalkan — Stok Fisik Telah Dibalik')
            ->assertSee('Revisi pesanan unit kerja')
            ->assertDontSee('id="postSaleModal"', false)
            ->assertDontSee('id="cancelSaleModal"', false)
            ->assertDontSee('id="deleteDraftModal"', false);
    }

    public function test_sales_js_modules_use_koperasi_confirm_without_native_confirm_or_alert(): void
    {
        $createJs = file_get_contents(resource_path('js/sales/draft-create.js'));
        $editJs = file_get_contents(resource_path('js/sales/draft-edit.js'));
        $lifecycleJs = file_get_contents(resource_path('js/sales/lifecycle-actions.js'));

        $this->assertNotFalse($createJs);
        $this->assertNotFalse($editJs);
        $this->assertNotFalse($lifecycleJs);

        foreach ([$createJs, $editJs, $lifecycleJs] as $source) {
            $this->assertDoesNotMatchRegularExpression('/\b(window\.)?(confirm|alert)\s*\(/', $source);
        }

        $this->assertStringContainsString('KoperasiConfirm.open', $createJs);
        $this->assertStringContainsString('KoperasiConfirm.open', $editJs);
        $this->assertStringNotContainsString('innerHTML', $lifecycleJs);
        $this->assertStringContainsString('submitting', $lifecycleJs);
    }
}


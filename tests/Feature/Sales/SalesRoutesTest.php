<?php

namespace Tests\Feature\Sales;

use App\Http\Controllers\Sales\SaleCancellationController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Sales\SaleItemController;
use App\Http\Controllers\Sales\SaleLookupController;
use App\Http\Controllers\Sales\SalePostingController;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SalesRoutesTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private Branch $branch;
    private WorkUnit $workUnit;
    private Product $goodsProduct;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Routes']);
        $this->branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->workUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'ATK']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'PRD-KERTAS',
            'name'        => 'Kertas A4',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        app(StockMutationService::class)->postSingleMutation([
            'product_id'       => $this->goodsProduct->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 25,
            'reference_number' => 'INIT-ROUTES',
            'transaction_at'   => '2026-11-20 08:00:00',
            'notes'            => 'Saldo awal routes test',
        ], $this->bendahara);
    }

    // =========================================================================
    // A. SALES ROUTE REGISTRATION
    // =========================================================================

    public function test_all_expected_sales_named_routes_are_registered_with_correct_actions_methods_and_auth(): void
    {
        $expected = [
            'sales.lookups.work-units' => [
                'uri'        => 'sales/lookups/work-units',
                'methods'    => ['GET', 'HEAD'],
                'controller' => SaleLookupController::class . '@workUnits',
            ],
            'sales.index' => [
                'uri'        => 'sales',
                'methods'    => ['GET', 'HEAD'],
                'controller' => SaleController::class . '@index',
            ],
            'sales.create' => [
                'uri'        => 'sales/create',
                'methods'    => ['GET', 'HEAD'],
                'controller' => SaleController::class . '@create',
            ],
            'sales.store' => [
                'uri'        => 'sales',
                'methods'    => ['POST'],
                'controller' => SaleController::class . '@store',
            ],
            'sales.edit' => [
                'uri'        => 'sales/{sale}/edit',
                'methods'    => ['GET', 'HEAD'],
                'controller' => SaleController::class . '@edit',
            ],
            'sales.show' => [
                'uri'        => 'sales/{sale}',
                'methods'    => ['GET', 'HEAD'],
                'controller' => SaleController::class . '@show',
            ],
            'sales.update' => [
                'uri'        => 'sales/{sale}',
                'methods'    => ['PUT', 'PATCH'],
                'controller' => SaleController::class . '@update',
            ],
            'sales.destroy' => [
                'uri'        => 'sales/{sale}',
                'methods'    => ['DELETE'],
                'controller' => SaleController::class . '@destroy',
            ],
            'sales.items.store' => [
                'uri'        => 'sales/{sale}/items',
                'methods'    => ['POST'],
                'controller' => SaleItemController::class . '@store',
            ],
            'sales.items.update' => [
                'uri'        => 'sales/{sale}/items/{item}',
                'methods'    => ['PUT', 'PATCH'],
                'controller' => SaleItemController::class . '@update',
            ],
            'sales.items.destroy' => [
                'uri'        => 'sales/{sale}/items/{item}',
                'methods'    => ['DELETE'],
                'controller' => SaleItemController::class . '@destroy',
            ],
            'sales.post' => [
                'uri'        => 'sales/{sale}/post',
                'methods'    => ['POST'],
                'controller' => SalePostingController::class . '@store',
            ],
            'sales.cancel' => [
                'uri'        => 'sales/{sale}/cancel',
                'methods'    => ['POST'],
                'controller' => SaleCancellationController::class . '@store',
            ],
        ];

        $routes = Route::getRoutes();
        $salesRoutes = collect($routes->getRoutes())->filter(
            static fn (IlluminateRoute $route): bool => str_starts_with((string) $route->getName(), 'sales.')
        );

        $this->assertCount(count($expected), $salesRoutes, 'Jumlah route sales.* harus persis 13 dan bebas duplikasi.');

        foreach ($expected as $name => $spec) {
            $route = $routes->getByName($name);
            $this->assertInstanceOf(IlluminateRoute::class, $route, "Named route {$name} harus terdaftar.");
            $this->assertSame($spec['uri'], $route->uri(), "URI route {$name} tidak sesuai.");
            $this->assertSame($spec['controller'], $route->getActionName(), "Controller action {$name} tidak sesuai.");

            foreach ($spec['methods'] as $verb) {
                $this->assertContains($verb, $route->methods(), "HTTP verb {$verb} wajib tersedia di {$name}.");
            }

            $middlewares = $route->gatherMiddleware();
            $this->assertContains('web', $middlewares, "Middleware web wajib aktif pada {$name}.");
            $this->assertContains('auth', $middlewares, "Middleware auth wajib aktif pada {$name}.");
        }

        // Pastikan tidak ada route operasional Direct Sales yang terdaftar
        $directRoutes = collect($routes->getRoutes())->filter(
            static fn (IlluminateRoute $route): bool => str_contains($route->uri(), 'direct')
                || str_contains((string) $route->getName(), 'direct')
        );
        $this->assertCount(0, $directRoutes, 'Route Direct Sales tidak boleh terdaftar pada M4.3.3.');
    }

    // =========================================================================
    // B. AUTHENTICATION PROTECTION ACROSS ALL HTTP VERBS
    // =========================================================================

    public function test_unauthenticated_requests_are_rejected_for_all_sales_routes(): void
    {
        // HTML GET/POST/PUT/PATCH/DELETE -> redirect ke login
        $this->get(route('sales.index'))->assertRedirect(route('login'));
        $this->get(route('sales.create'))->assertRedirect(route('login'));
        $this->get(route('sales.edit', 1))->assertRedirect(route('login'));
        $this->get(route('sales.show', 1))->assertRedirect(route('login'));
        $this->get(route('sales.lookups.work-units', ['branch_id' => 1]))->assertRedirect(route('login'));
        $this->post(route('sales.store'), [])->assertRedirect(route('login'));
        $this->put(route('sales.update', 1), [])->assertRedirect(route('login'));
        $this->patch(route('sales.update', 1), [])->assertRedirect(route('login'));
        $this->delete(route('sales.destroy', 1))->assertRedirect(route('login'));
        $this->post(route('sales.items.store', 1), [])->assertRedirect(route('login'));
        $this->put(route('sales.items.update', [1, 1]), [])->assertRedirect(route('login'));
        $this->patch(route('sales.items.update', [1, 1]), [])->assertRedirect(route('login'));
        $this->delete(route('sales.items.destroy', [1, 1]))->assertRedirect(route('login'));
        $this->post(route('sales.post', 1), [])->assertRedirect(route('login'));
        $this->post(route('sales.cancel', 1), [])->assertRedirect(route('login'));

        // JSON requests -> HTTP 401
        $this->getJson(route('sales.index'))->assertStatus(401);
        $this->getJson(route('sales.lookups.work-units', ['branch_id' => 1]))->assertStatus(401);
        $this->postJson(route('sales.store'), [])->assertStatus(401);
        $this->patchJson(route('sales.update', 1), [])->assertStatus(401);
        $this->deleteJson(route('sales.destroy', 1))->assertStatus(401);
    }

    // =========================================================================
    // D & E. ROUTE INTEGRATION & INDEX COMPATIBILITY
    // =========================================================================

    public function test_sales_index_provides_html_blade_view_and_json_listing(): void
    {
        $draftRes = $this->actingAs($this->bendahara)->postJson(route('sales.store'), [
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'notes'            => 'Bon Index Check',
        ]);
        $draftRes->assertStatus(201);
        $saleId = (int) $draftRes->json('data.id');

        // HTML GET /sales sekarang menampilkan halaman Blade Daftar Bon (M4.4.1)
        $this->actingAs($this->bendahara)
            ->get(route('sales.index'))
            ->assertStatus(200)
            ->assertViewIs('sales.index')
            ->assertSee('Daftar Bon Unit Kerja BNI');

        // JSON GET /sales tetap mengembalikan 200 dengan daftar Bon read-only
        $jsonRes = $this->actingAs($this->bendahara)->getJson(route('sales.index'));
        $jsonRes->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $saleId)
            ->assertJsonPath('data.0.status', 'draft');

        // Redirect setelah DELETE draft menuju sales.index tidak memicu RouteNotFoundException
        $this->actingAs($this->bendahara)
            ->delete(route('sales.destroy', $saleId))
            ->assertRedirect(route('sales.index'))
            ->assertSessionHas('success', 'Draft Bon berhasil dihapus.');

        // Mengikuti redirect ke sales.index menampilkan halaman index beserta flash message
        $this->actingAs($this->bendahara)
            ->get(route('sales.index'))
            ->assertStatus(200)
            ->assertViewIs('sales.index')
            ->assertSee('Draft Bon berhasil dihapus.');
    }

    public function test_full_http_lifecycle_via_registered_routes_delegates_to_domain_services(): void
    {
        // 1. Store Draft (POST /sales)
        $createRes = $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'notes'            => 'Draft awal',
        ]);
        $sale = Sale::firstOrFail();
        $createRes->assertRedirect(route('sales.show', $sale->id));
        $this->assertNull($sale->sale_number);

        // 2. Update Draft via PATCH (PATCH /sales/{sale})
        $this->actingAs($this->bendahara)->patch(route('sales.update', $sale->id), [
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'notes'            => 'Draft diperbarui via PATCH',
        ])->assertRedirect(route('sales.show', $sale->id));

        // 3. Add Item (POST /sales/{sale}/items) & Update Item via PATCH
        $addItemRes = $this->actingAs($this->bendahara)->postJson(route('sales.items.store', $sale->id), [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 3,
            'selling_price'     => '50000.00',
            'cooperative_price' => '45000.00',
        ]);
        $addItemRes->assertStatus(201);
        $itemId = (int) $addItemRes->json('data.id');

        $this->actingAs($this->bendahara)->patchJson(route('sales.items.update', [$sale->id, $itemId]), [
            'product_id'        => $this->goodsProduct->id,
            'quantity'          => 4,
            'selling_price'     => '50000.00',
            'cooperative_price' => '45000.00',
        ])->assertStatus(200);

        // 4. Posting Bon (POST /sales/{sale}/post)
        $postRes = $this->actingAs($this->bendahara)->post(route('sales.post', $sale->id), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Siti Aminah',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T10:30',
        ]);
        $postRes->assertRedirect(route('sales.show', $sale->id))
            ->assertSessionHas('success');

        $sale->refresh();
        $this->assertSame('posted', $sale->status);
        $this->assertNotNull($sale->sale_number);
        $this->assertSame(21, app(StockService::class)->getCurrentStock($this->goodsProduct->id));

        // 5. Cancel Bon (POST /sales/{sale}/cancel)
        $cancelRes = $this->actingAs($this->bendahara)->post(route('sales.cancel', $sale->id), [
            'cancellation_reason' => 'Revisi pengajuan unit kerja',
        ]);
        $cancelRes->assertRedirect(route('sales.show', $sale->id))
            ->assertSessionHas('success');

        $sale->refresh();
        $this->assertSame('cancelled', $sale->status);
        $this->assertSame(25, app(StockService::class)->getCurrentStock($this->goodsProduct->id));
        $this->assertSame(2, StockMutation::where('reference_number', $sale->sale_number)->count());

        // 6. Double cancel -> 409 JSON state_conflict & 404 on missing sale
        $this->actingAs($this->bendahara)->postJson(route('sales.cancel', $sale->id), [
            'cancellation_reason' => 'Coba cancel ulang',
        ])->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');

        $this->actingAs($this->bendahara)->getJson(route('sales.show', 999999))->assertStatus(404);
    }
}

<?php

namespace Tests\Feature\Ui;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Uix6FinalRegressionTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create([
            'name'  => 'Bendahara UIX6',
            'email' => 'bendahara.uix6@koperasiops.local',
        ]);
    }

    public function test_responsive_layout_a11y_and_modal_guards_are_in_place(): void
    {
        // Guest & login mobile padding + 44px touch target
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('px-4 sm:px-6 lg:px-8', false)
            ->assertSee('min-h-[44px]', false);

        // App layout: mobile sidebar ARIA, Escape close, print:hidden chrome, globalConfirmModal max-h-[90vh]
        $this->actingAs($this->bendahara)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="mobileSidebarToggle"', false)
            ->assertSee('aria-controls="appSidebar"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('id="mobileSidebarClose"', false)
            ->assertSee('print:hidden', false)
            ->assertSee('print:pl-0', false)
            ->assertSee('max-h-[90vh] overflow-y-auto', false);
    }

    public function test_no_native_confirm_or_alert_exists_in_resources_js_and_all_modals_have_viewport_bounds(): void
    {
        $jsIterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('js')));
        foreach ($jsIterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'js') {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            $this->assertNotFalse($content);
            $this->assertDoesNotMatchRegularExpression(
                '/\b(window\.)?(confirm|alert)\s*\(/',
                $content,
                "Found native confirm/alert in {$file->getPathname()}"
            );
        }

        $viewIterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($viewIterator as $file) {
            if (!$file->isFile() || !str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $path = str_replace('\\', '/', $file->getPathname());
            if (str_contains($path, 'pdf.blade.php') || str_contains($path, 'layouts/app.blade.php')) {
                continue;
            }
            $content = file_get_contents($path);
            $this->assertNotFalse($content);
            if (str_contains($content, 'fixed inset-0')) {
                $this->assertStringContainsString('role="dialog"', $content, "Modal in {$path} missing role=dialog");
                $this->assertStringContainsString('aria-modal="true"', $content, "Modal in {$path} missing aria-modal=true");
                $this->assertStringContainsString('max-h-', $content, "Modal in {$path} missing max-h viewport cap");
            }
        }
    }

    public function test_end_to_end_operational_smoke_flow_from_master_to_pdf(): void
    {
        // 1. Master Data
        $category = Category::create(['name' => 'Alat Tulis Kantor', 'is_active' => true]);
        $unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim', 'is_active' => true]);
        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $workUnit = WorkUnit::create(['branch_id' => $branch->id, 'name' => 'Umum', 'code' => 'UMM-01', 'is_active' => true]);
        $supplier = Supplier::create(['name' => 'CV Sumber Makmur', 'code' => 'SUP-01', 'is_active' => true]);
        $product = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'ATK-E2E',
            'name'        => 'Kertas F4 80gr',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        // 2. Inventory: Barang Masuk via HTTP
        $this->actingAs($this->bendahara)->post(route('inventory.in.store'), [
            'product_id'       => $product->id,
            'supplier_id'      => $supplier->id,
            'quantity'         => 10,
            'transaction_date' => '2026-12-01',
            'transaction_at'   => '2026-12-01 09:00:00',
            'reference_number' => 'PO-E2E-001',
            'reason'           => 'Stok Awal E2E',
        ])->assertRedirect();

        $this->actingAs($this->bendahara)->get(route('inventory.overview'))
            ->assertOk()
            ->assertSee('Kertas F4 80gr');

        // 3. Sales Bon: Buat Draft + Posting via HTTP
        $this->actingAs($this->bendahara)->post(route('sales.store'), [
            'transaction_date' => '2026-12-02',
            'branch_id'        => $branch->id,
            'work_unit_id'     => $workUnit->id,
            'pic_name'         => 'Budi E2E',
            'items'            => [
                [
                    'product_id'        => $product->id,
                    'quantity'          => 3,
                    'selling_price'     => '60000.00',
                    'cooperative_price' => '52000.00',
                ],
            ],
        ])->assertRedirect();

        $sale = Sale::query()->latest('id')->firstOrFail();

        $this->actingAs($this->bendahara)->post(route('sales.post', $sale->id), [
            'branch_id'        => $branch->id,
            'work_unit_id'     => $workUnit->id,
            'pic_name'         => 'Budi E2E',
            'transaction_date' => '2026-12-02',
            'transaction_at'   => '2026-12-02 11:00:00',
        ])->assertRedirect(route('sales.show', $sale->id));

        $sale->refresh();
        $this->assertSame('posted', $sale->status);
        $this->assertNotNull($sale->sale_number);

        // 4. Billing: Kandidat -> Buat Draft -> Terbitkan Invoice TBD-07
        $this->actingAs($this->bendahara)->get(route('billing.candidates.index'))
            ->assertOk()
            ->assertSee($sale->sale_number);

        $this->actingAs($this->bendahara)->post(route('billing.invoices.store'), [
            'branch_id'    => $branch->id,
            'invoice_date' => '2026-12-03',
            'subject'      => 'Tagihan E2E UIX6',
            'sale_ids'     => [$sale->id],
        ])->assertRedirect();

        $invoice = Invoice::query()->latest('id')->firstOrFail();

        $this->actingAs($this->bendahara)->post(route('billing.invoices.issue', $invoice->id), [
            'sequence_number' => '099',
        ])->assertRedirect(route('billing.invoices.show', $invoice->id));

        $invoice->refresh();
        $this->assertSame('issued', $invoice->status);
        $this->assertSame('TLA/KSC/099', $invoice->invoice_number);

        // 5. PDF Nota Tagihan (stream + download)
        $pdfRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', $invoice->id));
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        $downloadRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.pdf', [$invoice->id, 'download' => 1]));
        $downloadRes->assertOk();
        $this->assertStringContainsString('attachment;', (string) $downloadRes->headers->get('Content-Disposition'));
    }
}


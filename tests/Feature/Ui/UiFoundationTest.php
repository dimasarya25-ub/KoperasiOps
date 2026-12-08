<?php

namespace Tests\Feature\Ui;

use App\Models\Branch;
use App\Models\Invoice;
use App\Models\Sale;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class UiFoundationTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create([
            'name'  => 'Bendahara UIX1',
            'email' => 'bendahara.uix1@koperasiops.local',
        ]);
    }

    public function test_shared_layout_renders_complete_navigation_print_helpers_and_confirm_modal(): void
    {
        $response = $this->actingAs($this->bendahara)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('KoperasiOps')
            ->assertSee('Dashboard')
            ->assertSee('PDF Nota Tagihan')
            ->assertSee(route('billing.invoices.index', ['status' => 'issued']), false)
            ->assertSee('id="globalConfirmModal"', false)
            ->assertSee('data-confirm-modal', false)
            ->assertSee('print:hidden', false)
            ->assertSee('print:pl-0', false)
            ->assertDontSee("return confirm('Apakah Anda yakin ingin keluar dari sistem?');", false);
    }

    public function test_inventory_sidebar_exposes_stock_out_and_stock_adjustment_routes(): void
    {
        $response = $this->actingAs($this->bendahara)->get(route('inventory.overview'));

        $response->assertOk()
            ->assertSee('Persediaan')
            ->assertSee('Ringkasan Stok')
            ->assertSee('Saldo Awal')
            ->assertSee('Barang Masuk')
            ->assertSee('Barang Keluar')
            ->assertSee('Stok Opname')
            ->assertSee('Riwayat Mutasi')
            ->assertSee(route('inventory.out.create'), false)
            ->assertSee(route('inventory.adjustment.create'), false);
    }

    public function test_topbar_module_badge_matches_master_data_route(): void
    {
        $response = $this->actingAs($this->bendahara)->get(route('master.products.index'));

        $response->assertOk()
            ->assertSee('Master Data');
    }

    public function test_reusable_ui_components_render_consistently(): void
    {
        $headerHtml = Blade::render(
            '<x-ui.page-header title="Judul Uji" description="Deskripsi ringkas" badge="Aktif" :breadcrumbs="$breadcrumbs"><x-slot:actions><a href="/contoh">Aksi</a></x-slot:actions></x-ui.page-header>',
            [
                'breadcrumbs' => [
                    ['label' => 'Dashboard', 'url' => '/dashboard'],
                    ['label' => 'Judul Uji'],
                ],
            ]
        );

        $this->assertStringContainsString('Judul Uji', $headerHtml);
        $this->assertStringContainsString('Deskripsi ringkas', $headerHtml);
        $this->assertStringContainsString('Dashboard', $headerHtml);
        $this->assertStringContainsString('Aksi', $headerHtml);

        $cardHtml = Blade::render('<x-ui.card title="Panel Data"><p>Isi kartu</p></x-ui.card>');
        $this->assertStringContainsString('Panel Data', $cardHtml);
        $this->assertStringContainsString('Isi kartu', $cardHtml);

        $alertHtml = Blade::render('<x-ui.alert type="warning" title="Perhatian" dismissible>Cek stok barang.</x-ui.alert>');
        $this->assertStringContainsString('Perhatian', $alertHtml);
        $this->assertStringContainsString('Cek stok barang.', $alertHtml);
        $this->assertStringContainsString('Tutup pemberitahuan', $alertHtml);

        foreach (['empty', 'not_found', 'filtered', 'prerequisite'] as $type) {
            $emptyHtml = Blade::render(
                '<x-ui.empty-state :type="$type" action-url="/target" action-label="Lanjutkan" />',
                ['type' => $type]
            );
            $this->assertStringContainsString('data-empty-state="' . $type . '"', $emptyHtml);
            $this->assertStringContainsString('Lanjutkan', $emptyHtml);
        }
    }

    public function test_custom_error_pages_render_indonesian_copy_and_safe_navigation(): void
    {
        $expected = [
            'errors.403' => ['Kode 403', 'Akses Ditolak'],
            'errors.404' => ['Kode 404', 'Halaman Tidak Ditemukan'],
            'errors.419' => ['Kode 419', 'Sesi Halaman Kedaluwarsa', 'Muat Ulang Halaman'],
            'errors.500' => ['Kode 500', 'Terjadi Gangguan Sistem', 'Coba Lagi'],
        ];

        foreach ($expected as $view => $phrases) {
            auth()->logout();
            $guestHtml = view($view)->render();
            foreach ($phrases as $phrase) {
                $this->assertStringContainsString($phrase, $guestHtml);
            }
            $this->assertStringContainsString('Ke Halaman Login', $guestHtml);
            $this->assertStringNotContainsString('SQLSTATE', $guestHtml);
            $this->assertStringNotContainsString('Stack trace', $guestHtml);

            $this->actingAs($this->bendahara);
            $authHtml = view($view)->render();
            $this->assertStringContainsString('Kembali ke Dashboard', $authHtml);
        }
    }

    public function test_unknown_route_returns_custom_404_page(): void
    {
        $response = $this->actingAs($this->bendahara)->get('/halaman-tidak-ditemukan-uix1');

        $response->assertStatus(404)
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Dashboard');
    }

    public function test_all_sidebar_and_detail_edit_routes_render_with_expected_active_states(): void
    {
        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $workUnit = WorkUnit::create(['branch_id' => $branch->id, 'name' => 'Frontliner', 'code' => 'FL-01', 'is_active' => true]);

        $draftBon = Sale::create([
            'sale_number'              => 'BON-UIX1-001',
            'transaction_type'         => 'bon',
            'branch_id'                => $branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC UIX1',
            'transaction_date'         => '2026-12-01',
            'transaction_at'           => '2026-12-01 09:00:00',
            'status'                   => 'draft',
            'billing_status'           => 'non_billable',
            'total_selling_amount'     => '0.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
            'created_by'               => $this->bendahara->id,
        ]);

        $draftInvoice = Invoice::create([
            'branch_id'                => $branch->id,
            'branch_name_snapshot'     => $branch->name,
            'branch_code_snapshot'     => $branch->code,
            'invoice_date'             => '2026-12-01',
            'status'                   => 'draft',
            'total_selling_amount'     => '0.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
            'created_by'               => $this->bendahara->id,
        ]);

        $routes = [
            'dashboard'                                                      => 'Dashboard',
            'master.products.index'                                          => 'Master Data',
            'master.categories.index'                                        => 'Master Data',
            'master.units.index'                                             => 'Master Data',
            'master.branches.index'                                          => 'Master Data',
            'master.work-units.index'                                        => 'Master Data',
            'master.suppliers.index'                                         => 'Master Data',
            'inventory.overview'                                             => 'Persediaan',
            'inventory.initial-stock.create'                                 => 'Persediaan',
            'inventory.in.create'                                            => 'Persediaan',
            'inventory.out.create'                                           => 'Persediaan',
            'inventory.adjustment.create'                                    => 'Persediaan',
            'inventory.history.index'                                        => 'Persediaan',
            'sales.index'                                                    => 'Bon &amp; Penjualan',
            'sales.create'                                                   => 'Bon &amp; Penjualan',
            'billing.candidates.index'                                       => 'Penagihan',
            'billing.invoices.index'                                         => 'Penagihan',
            'billing.invoices.create'                                        => 'Penagihan',
        ];

        foreach ($routes as $routeName => $expectedBadge) {
            $res = $this->actingAs($this->bendahara)->get(route($routeName));
            $res->assertOk()->assertSee($expectedBadge, false);
        }

        // Subhalaman detail & edit Bon memicu active state Daftar Bon Unit Kerja
        foreach ([route('sales.show', $draftBon), route('sales.edit', $draftBon)] as $url) {
            $res = $this->actingAs($this->bendahara)->get($url);
            $res->assertOk();
            $this->assertMatchesRegularExpression(
                '/href="' . preg_quote(route('sales.index'), '/') . '"\s+class="[^"]*text-teal-300 font-semibold bg-slate-800\/80/',
                $res->getContent()
            );
        }

        // Subhalaman detail, edit, & preview Invoice memicu active state Daftar Invoice
        foreach ([
            route('billing.invoices.show', $draftInvoice),
            route('billing.invoices.edit', $draftInvoice),
            route('billing.invoices.preview', $draftInvoice),
        ] as $url) {
            $res = $this->actingAs($this->bendahara)->get($url);
            $res->assertOk();
            $this->assertMatchesRegularExpression(
                '/href="' . preg_quote(route('billing.invoices.index'), '/') . '"\s+class="[^"]*text-teal-300 font-semibold bg-slate-800\/80/',
                $res->getContent()
            );
        }

        // Tautan PDF Nota Tagihan (status=issued) menyorot menu PDF Nota Tagihan tanpa bentrok dengan Daftar Invoice
        $issuedListRes = $this->actingAs($this->bendahara)->get(route('billing.invoices.index', ['status' => 'issued']));
        $issuedListRes->assertOk();
        $this->assertMatchesRegularExpression(
            '/href="' . preg_quote(route('billing.invoices.index', ['status' => 'issued']), '/') . '"[^>]*class="[^"]*bg-teal-600\/15 text-teal-400/',
            $issuedListRes->getContent()
        );
    }
}


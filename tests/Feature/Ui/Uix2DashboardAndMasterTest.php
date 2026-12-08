<?php

namespace Tests\Feature\Ui;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Uix2DashboardAndMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create([
            'name'  => 'Bendahara UIX2',
            'email' => 'bendahara.uix2@koperasiops.local',
        ]);
    }

    public function test_dashboard_displays_operational_header_stats_quick_actions_and_honest_empty_state(): void
    {
        $category = Category::create(['name' => 'ATK']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
        Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'name'        => 'Pulpen Biru',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);
        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        WorkUnit::create(['branch_id' => $branch->id, 'name' => 'Frontliner', 'code' => 'FL', 'is_active' => true]);

        $response = $this->actingAs($this->bendahara)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Selamat Datang, Bendahara UIX2')
            ->assertSee('Total Produk')
            ->assertSee('Total Unit Kerja')
            ->assertSee('Bon Bulan Ini')
            ->assertSee('Penjualan Bulan Ini')
            ->assertSee('Rp 0,00')
            ->assertSee('Cabang BNI')
            ->assertSee('Supplier Rekanan')
            ->assertSee('Aksi Cepat Operasional')
            ->assertSee('Buat Bon Baru')
            ->assertSee('data-empty-state="empty"', false)
            ->assertDontSee('Peta Tahapan')
            ->assertDontSee('PHP 8.2.12');
    }

    public function test_dashboard_calculates_current_month_bon_and_sales_excluding_draft_cancelled_direct_and_other_months(): void
    {
        $now = now(config('app.timezone', 'Asia/Jakarta'));
        $currentDate = $now->copy()->startOfMonth()->addDays(2)->toDateString();
        $prevMonthDate = $now->copy()->startOfMonth()->subDay()->toDateString();

        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $unit = WorkUnit::create(['branch_id' => $branch->id, 'name' => 'Frontliner', 'code' => 'FL', 'is_active' => true]);

        // 2 Posted Bon bulan berjalan -> harus masuk perhitungan (2 Bon, Rp 350.000,00)
        Sale::create([
            'sale_number'          => 'BON-CUR-001',
            'transaction_type'     => 'bon',
            'branch_id'            => $branch->id,
            'work_unit_id'         => $unit->id,
            'pic_name'             => 'PIC 1',
            'transaction_date'     => $currentDate,
            'transaction_at'       => $currentDate . ' 09:00:00',
            'status'               => 'posted',
            'billing_status'       => 'unbilled',
            'total_selling_amount' => '125000.00',
            'created_by'           => $this->bendahara->id,
        ]);

        Sale::create([
            'sale_number'          => 'BON-CUR-002',
            'transaction_type'     => 'bon',
            'branch_id'            => $branch->id,
            'work_unit_id'         => $unit->id,
            'pic_name'             => 'PIC 2',
            'transaction_date'     => $currentDate,
            'transaction_at'       => $currentDate . ' 10:00:00',
            'status'               => 'posted',
            'billing_status'       => 'billed',
            'total_selling_amount' => '225000.00',
            'created_by'           => $this->bendahara->id,
        ]);

        // Draft Bon bulan berjalan -> tidak masuk posted count & total penjualan, terhitung di sub-info draft
        Sale::create([
            'sale_number'          => null,
            'transaction_type'     => 'bon',
            'branch_id'            => $branch->id,
            'work_unit_id'         => $unit->id,
            'pic_name'             => 'PIC Draft',
            'transaction_date'     => $currentDate,
            'transaction_at'       => $currentDate . ' 11:00:00',
            'status'               => 'draft',
            'billing_status'       => 'non_billable',
            'total_selling_amount' => '999000.00',
            'created_by'           => $this->bendahara->id,
        ]);

        // Cancelled Bon bulan berjalan -> TIDAK boleh dihitung sebagai transaksi aktif/penjualan
        Sale::create([
            'sale_number'          => 'BON-CANCEL-001',
            'transaction_type'     => 'bon',
            'branch_id'            => $branch->id,
            'work_unit_id'         => $unit->id,
            'pic_name'             => 'PIC Cancel',
            'transaction_date'     => $currentDate,
            'transaction_at'       => $currentDate . ' 12:00:00',
            'status'               => 'cancelled',
            'billing_status'       => 'non_billable',
            'total_selling_amount' => '750000.00',
            'created_by'           => $this->bendahara->id,
        ]);

        // Posted Bon bulan lalu -> tidak masuk bulan berjalan
        Sale::create([
            'sale_number'          => 'BON-PREV-001',
            'transaction_type'     => 'bon',
            'branch_id'            => $branch->id,
            'work_unit_id'         => $unit->id,
            'pic_name'             => 'PIC Prev',
            'transaction_date'     => $prevMonthDate,
            'transaction_at'       => $prevMonthDate . ' 09:00:00',
            'status'               => 'posted',
            'billing_status'       => 'unbilled',
            'total_selling_amount' => '500000.00',
            'created_by'           => $this->bendahara->id,
        ]);

        // Direct sale bulan berjalan -> tidak masuk scope Bon
        Sale::create([
            'sale_number'          => 'DIR-CUR-001',
            'transaction_type'     => 'direct',
            'branch_id'            => null,
            'work_unit_id'         => null,
            'pic_name'             => 'Umum',
            'transaction_date'     => $currentDate,
            'transaction_at'       => $currentDate . ' 13:00:00',
            'status'               => 'posted',
            'billing_status'       => 'non_billable',
            'total_selling_amount' => '88000.00',
            'created_by'           => $this->bendahara->id,
        ]);

        $response = $this->actingAs($this->bendahara)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('stats', function (array $stats): bool {
                return $stats['bon_this_month_count'] === 2
                    && $stats['bon_draft_this_month_count'] === 1
                    && $stats['sales_this_month_amount'] === '350000.00';
            })
            ->assertSee('Rp 350.000,00')
            ->assertDontSee('DIR-CUR-001');
    }

    public function test_dashboard_lists_five_latest_bons_deterministically_with_status_and_detail_link(): void
    {
        $branch = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NG', 'is_active' => true]);
        $unit = WorkUnit::create(['branch_id' => $branch->id, 'name' => 'PMC 1', 'code' => 'PMC-1', 'is_active' => true]);

        $created = [];
        for ($i = 1; $i <= 6; $i++) {
            $date = sprintf('2026-12-0%d', $i);
            $created[$i] = Sale::create([
                'sale_number'          => 'BON-LAT-00' . $i,
                'transaction_type'     => 'bon',
                'branch_id'            => $branch->id,
                'work_unit_id'         => $unit->id,
                'pic_name'             => 'PIC ' . $i,
                'transaction_date'     => $date,
                'transaction_at'       => $date . ' 09:00:00',
                'status'               => $i === 5 ? 'cancelled' : 'posted',
                'billing_status'       => $i === 5 ? 'non_billable' : 'unbilled',
                'total_selling_amount' => (string) ($i * 10000) . '.00',
                'created_by'           => $this->bendahara->id,
            ]);
        }

        $response = $this->actingAs($this->bendahara)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('recentBons', fn ($bons) => $bons->count() === 5
                && $bons->first()->id === $created[6]->id
                && $bons->last()->id === $created[2]->id)
            ->assertSee('BON-LAT-006')
            ->assertSee('BON-LAT-005')
            ->assertSee('Cancelled')
            ->assertSee('Posted')
            ->assertSee('PMC 1')
            ->assertSee(route('sales.show', $created[6]->id), false)
            ->assertDontSee('BON-LAT-001');
    }

    public function test_master_indexes_distinguish_empty_and_filtered_states_and_use_confirm_modal(): void
    {
        foreach ([
            'master.products.index',
            'master.categories.index',
            'master.branches.index',
            'master.work-units.index',
        ] as $routeName) {
            $emptyRes = $this->actingAs($this->bendahara)->get(route($routeName));
            $emptyRes->assertOk()
                ->assertSee('data-empty-state="empty"', false);

            $filteredRes = $this->actingAs($this->bendahara)->get(route($routeName, ['q' => 'TIDAK-ADA-999']));
            $filteredRes->assertOk()
                ->assertSee('data-empty-state="filtered"', false)
                ->assertSee('Reset Filter');
        }

        // Isi data agar tombol Hapus tampil & pastikan tidak memakai inline confirm()
        $category = Category::create(['name' => 'Minuman']);
        $unit = Unit::create(['name' => 'Botol', 'symbol' => 'btl']);
        Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'name'        => 'Air Mineral',
            'type'        => 'goods',
            'min_stock'   => 10,
            'is_active'   => true,
        ]);
        $branch = Branch::create(['name' => 'KCP Ngunut', 'code' => 'KCP-NG', 'is_active' => true]);
        WorkUnit::create(['branch_id' => $branch->id, 'name' => 'PMC 1', 'code' => 'PMC-1', 'is_active' => true]);

        foreach ([
            'master.products.index',
            'master.categories.index',
            'master.branches.index',
            'master.work-units.index',
        ] as $routeName) {
            $res = $this->actingAs($this->bendahara)->get(route($routeName));
            $res->assertOk()
                ->assertSee('data-confirm-modal', false)
                ->assertDontSee('return confirm(', false);
        }
    }

    public function test_master_create_forms_render_prerequisite_alerts_and_validation_errors(): void
    {
        // Tanpa kategori & satuan aktif, form tambah produk menampilkan warning prasyarat
        $this->actingAs($this->bendahara)->get(route('master.products.create'))
            ->assertOk()
            ->assertSee('Prasyarat Master Data Belum Lengkap');

        // Tanpa cabang aktif, form tambah unit kerja menampilkan warning prasyarat
        $this->actingAs($this->bendahara)->get(route('master.work-units.create'))
            ->assertOk()
            ->assertSee('Belum Ada Cabang BNI Aktif');

        // Submit kosong memunculkan pesan validasi
        $this->actingAs($this->bendahara)
            ->from(route('master.categories.create'))
            ->post(route('master.categories.store'), ['name' => ''])
            ->assertRedirect(route('master.categories.create'))
            ->assertSessionHasErrors(['name']);
    }
}


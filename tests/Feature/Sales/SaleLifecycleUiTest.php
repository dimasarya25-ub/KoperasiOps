<?php

namespace Tests\Feature\Sales;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use App\Services\SaleCancellationService;
use App\Services\SaleDraftService;
use App\Services\SalePostingService;
use App\Services\StockMutationService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SaleLifecycleUiTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private Branch $branch;
    private WorkUnit $workUnit;
    private Product $goodsProduct;
    private Product $serviceProduct;
    private SaleDraftService $draftService;
    private SalePostingService $postingService;
    private SaleCancellationService $cancellationService;
    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bendahara = User::factory()->create(['name' => 'Bendahara Lifecycle']);
        $this->branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $this->workUnit = WorkUnit::create([
            'branch_id' => $this->branch->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Siti Aminah',
            'is_active' => true,
        ]);

        $category = Category::create(['name' => 'ATK & Layanan']);
        $unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);

        $this->goodsProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'ATK-LC-01',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 2,
            'is_active'   => true,
        ]);

        $this->serviceProduct = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'JSA-LC-01',
            'name'        => 'Jasa Fotocopy Laporan',
            'type'        => 'service',
            'min_stock'   => null,
            'is_active'   => true,
        ]);

        $this->draftService = app(SaleDraftService::class);
        $this->postingService = app(SalePostingService::class);
        $this->cancellationService = app(SaleCancellationService::class);
        $this->stockService = app(StockService::class);

        app(StockMutationService::class)->postSingleMutation([
            'product_id'       => $this->goodsProduct->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 20,
            'reference_number' => 'INIT-LIFECYCLE',
            'transaction_at'   => '2026-11-01 08:00:00',
        ], $this->bendahara);
    }

    private function createReadyDraft(int $goodsQty = 5): Sale
    {
        return $this->draftService->createDraft([
            'transaction_date' => '2026-11-25',
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Siti Aminah',
            'notes'            => 'Bon Pengajuan Harian',
            'items'            => [
                [
                    'product_id'        => $this->goodsProduct->id,
                    'quantity'          => $goodsQty,
                    'selling_price'     => '50000.00',
                    'cooperative_price' => '42000.00',
                ],
                [
                    'product_id'        => $this->serviceProduct->id,
                    'quantity'          => 2,
                    'selling_price'     => '10000.00',
                    'cooperative_price' => '7500.00',
                ],
            ],
        ], $this->bendahara);
    }

    // =========================================================================
    // A. POSTING BON UI & LIFECYCLE
    // =========================================================================

    public function test_posting_ui_is_only_rendered_for_draft_with_explicit_empty_transaction_at_input(): void
    {
        $draft = $this->createReadyDraft();

        $draftResponse = $this->actingAs($this->bendahara)->get(route('sales.show', $draft->id));
        $draftResponse->assertStatus(200)
            ->assertSee('Posting Bon')
            ->assertSee('id="postSaleModal"', false)
            ->assertSee('id="postSaleForm"', false)
            ->assertSee('action="' . route('sales.post', $draft->id) . '"', false)
            ->assertSee('KCU Tulungagung')
            ->assertSee('Frontliner')
            ->assertSee('Siti Aminah')
            ->assertSee('Kertas HVS A4')
            ->assertDontSee('id="cancelSaleModal"', false);

        // Input transaction_at harus eksplisit kosong saat draft belum memiliki transaction_at
        $this->assertMatchesRegularExpression('/id="post_transaction_at"[^>]*value=""/', $draftResponse->getContent());
    }

    public function test_posting_validation_failure_preserves_detail_and_successful_post_updates_status_and_locks_ui(): void
    {
        $draft = $this->createReadyDraft(6);

        // 1. Tanggal transaction_at berbeda dengan transaction_date -> validasi ditolak, kembali ke show dengan error
        $mismatchRes = $this->from(route('sales.show', $draft->id))
            ->actingAs($this->bendahara)
            ->post(route('sales.post', $draft->id), [
                '_action_modal'    => 'post',
                'branch_id'        => $this->branch->id,
                'work_unit_id'     => $this->workUnit->id,
                'pic_name'         => 'Siti Aminah',
                'transaction_date' => '2026-11-25',
                'transaction_at'   => '2026-11-24T10:30',
            ]);

        $mismatchRes->assertRedirect(route('sales.show', $draft->id));
        $mismatchRes->assertSessionHasErrors(['transaction_at']);
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // 2. Posting valid -> sukses ke status posted, redirect ke sales.show, stok berkurang
        $postRes = $this->actingAs($this->bendahara)
            ->post(route('sales.post', $draft->id), [
                '_action_modal'    => 'post',
                'branch_id'        => $this->branch->id,
                'work_unit_id'     => $this->workUnit->id,
                'pic_name'         => 'Siti Aminah',
                'transaction_date' => '2026-11-25',
                'transaction_at'   => '2026-11-25T10:30',
            ]);

        $postRes->assertRedirect(route('sales.show', $draft->id));
        $postRes->assertSessionHas('success');

        $draft->refresh();
        $this->assertSame('posted', $draft->status);
        $this->assertNotNull($draft->sale_number);
        $this->assertSame(14, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // 3. Halaman detail posted tidak menampilkan UI posting/edit/hapus draft, hanya pembatalan
        $postedShow = $this->actingAs($this->bendahara)->get(route('sales.show', $draft->id));
        $postedShow->assertStatus(200)
            ->assertSee($draft->sale_number)
            ->assertSee('Posted')
            ->assertSee('Batalkan Bon')
            ->assertDontSee('id="postSaleModal"', false)
            ->assertDontSee('id="deleteDraftModal"', false)
            ->assertDontSee(route('sales.edit', $draft->id));

        // 4. Bon posted tidak dapat diposting ulang
        $repostJson = $this->actingAs($this->bendahara)->postJson(route('sales.post', $draft->id), [
            'branch_id'        => $this->branch->id,
            'work_unit_id'     => $this->workUnit->id,
            'pic_name'         => 'Siti Aminah',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T11:00',
        ]);
        $repostJson->assertStatus(409)->assertJsonPath('error_type', 'state_conflict');
        $this->assertSame(14, $this->stockService->getCurrentStock($this->goodsProduct->id));
    }

    public function test_posting_insufficient_stock_surfaces_treasurer_error_without_changing_draft(): void
    {
        $draft = $this->createReadyDraft(999);

        $res = $this->from(route('sales.show', $draft->id))
            ->actingAs($this->bendahara)
            ->post(route('sales.post', $draft->id), [
                '_action_modal'    => 'post',
                'branch_id'        => $this->branch->id,
                'work_unit_id'     => $this->workUnit->id,
                'pic_name'         => 'Siti Aminah',
                'transaction_date' => '2026-11-25',
                'transaction_at'   => '2026-11-25T09:00',
            ]);

        $res->assertRedirect(route('sales.show', $draft->id));
        $res->assertSessionHasErrors(['stock']);
        $res->assertSessionHas('error');
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsProduct->id));
    }

    // =========================================================================
    // B. CANCELLATION BON UI & LIFECYCLE
    // =========================================================================

    public function test_cancellation_requires_reason_succeeds_when_unbilled_and_blocks_double_cancel(): void
    {
        $draft = $this->createReadyDraft(4);
        $posted = $this->postingService->postSale($draft->id, [
            'transaction_at' => '2026-11-25T13:15',
        ], $this->bendahara);
        $this->assertSame(16, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // 1. Reason kosong / whitespace ditolak
        $emptyReasonRes = $this->from(route('sales.show', $posted->id))
            ->actingAs($this->bendahara)
            ->post(route('sales.cancel', $posted->id), [
                '_action_modal'       => 'cancel',
                'cancellation_reason' => '   ',
            ]);

        $emptyReasonRes->assertRedirect(route('sales.show', $posted->id));
        $emptyReasonRes->assertSessionHasErrors(['cancellation_reason']);
        $this->assertSame('posted', $posted->fresh()->status);
        $this->assertSame(16, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // 2. Pembatalan valid pada posted unbilled berhasil -> status cancelled, stok kembali 20
        $cancelRes = $this->actingAs($this->bendahara)
            ->post(route('sales.cancel', $posted->id), [
                '_action_modal'       => 'cancel',
                'cancellation_reason' => 'Pembatalan resmi sesuai surat revisi unit kerja',
            ]);

        $cancelRes->assertRedirect(route('sales.show', $posted->id));
        $cancelRes->assertSessionHas('success');

        $posted->refresh();
        $this->assertSame('cancelled', $posted->status);
        $this->assertSame('Pembatalan resmi sesuai surat revisi unit kerja', $posted->cancellation_reason);
        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // 3. Halaman detail cancelled tidak lagi memiliki tombol posting, batal, edit, maupun hapus
        $cancelledShow = $this->actingAs($this->bendahara)->get(route('sales.show', $posted->id));
        $cancelledShow->assertStatus(200)
            ->assertSee('Cancelled')
            ->assertSee('Pembatalan resmi sesuai surat revisi unit kerja')
            ->assertDontSee('id="cancelSaleModal"', false)
            ->assertDontSee('id="postSaleModal"', false)
            ->assertDontSee('id="deleteDraftModal"', false);

        // 4. Bon cancelled tidak dapat dibatalkan ulang
        $this->actingAs($this->bendahara)
            ->postJson(route('sales.cancel', $posted->id), [
                'cancellation_reason' => 'Coba cancel kedua kalinya',
            ])
            ->assertStatus(409)
            ->assertJsonPath('error_type', 'state_conflict');
    }

    public function test_cancellation_is_rejected_when_any_item_is_billed(): void
    {
        $draft = $this->createReadyDraft(3);
        $posted = $this->postingService->postSale($draft->id, [
            'transaction_at' => '2026-11-25T14:00',
        ], $this->bendahara);

        // Simulasikan item sudah berstatus billed (Phase 5 billing lock)
        $item = $posted->items()->firstOrFail();
        SaleItem::whereKey($item->id)->update(['billing_status' => 'billed']);

        $res = $this->from(route('sales.show', $posted->id))
            ->actingAs($this->bendahara)
            ->post(route('sales.cancel', $posted->id), [
                '_action_modal'       => 'cancel',
                'cancellation_reason' => 'Coba batalkan item yang sudah ditagihkan',
            ]);

        $res->assertRedirect(route('sales.show', $posted->id));
        $res->assertSessionHas('error');
        $this->assertSame('posted', $posted->fresh()->status);
        $this->assertSame(17, $this->stockService->getCurrentStock($this->goodsProduct->id));
    }

    // =========================================================================
    // C. DRAFT DELETION UI & PROTECTION
    // =========================================================================

    public function test_draft_deletion_succeeds_while_posted_and_cancelled_cannot_be_deleted_and_failed_delete_preserves_data(): void
    {
        $draftToDelete = $this->createReadyDraft(2);
        $draftItemIds = $draftToDelete->items()->pluck('id')->all();
        $this->assertCount(2, $draftItemIds);

        // 1. UI draft menampilkan modal konfirmasi hapus draft permanen
        $this->actingAs($this->bendahara)
            ->get(route('sales.show', $draftToDelete->id))
            ->assertStatus(200)
            ->assertSee('Hapus Draft')
            ->assertSee('id="deleteDraftModal"', false)
            ->assertSee('action="' . route('sales.destroy', $draftToDelete->id) . '"', false);

        // 2. Delete draft berhasil -> redirect ke daftar Bon dengan flash message, data & item terhapus
        $deleteRes = $this->actingAs($this->bendahara)
            ->delete(route('sales.destroy', $draftToDelete->id));

        $deleteRes->assertRedirect(route('sales.index'));
        $deleteRes->assertSessionHas('success', 'Draft Bon berhasil dihapus.');
        $this->assertDatabaseMissing('sales', ['id' => $draftToDelete->id]);
        foreach ($draftItemIds as $itemId) {
            $this->assertDatabaseMissing('sale_items', ['id' => $itemId]);
        }
        // Pastikan mutasi stok awal tidak tersentuh
        $this->assertSame(20, $this->stockService->getCurrentStock($this->goodsProduct->id));

        // 3. Bon posted tidak punya UI delete & ditolak server tanpa menghapus data maupun itemnya
        $postedDraft = $this->createReadyDraft(4);
        $posted = $this->postingService->postSale($postedDraft->id, [
            'transaction_at' => '2026-11-25T16:00',
        ], $this->bendahara);

        $failDeletePosted = $this->from(route('sales.show', $posted->id))
            ->actingAs($this->bendahara)
            ->delete(route('sales.destroy', $posted->id));

        $failDeletePosted->assertRedirect(route('sales.show', $posted->id));
        $failDeletePosted->assertSessionHas('error');
        $this->assertDatabaseHas('sales', ['id' => $posted->id, 'status' => 'posted']);
        $this->assertSame(2, $posted->items()->count());

        // Data tetap terlihat utuh pada UI detail setelah kegagalan delete
        $this->actingAs($this->bendahara)
            ->get(route('sales.show', $posted->id))
            ->assertStatus(200)
            ->assertSee($posted->sale_number)
            ->assertSee('Kertas HVS A4');

        // 4. Bon cancelled juga ditolak delete tanpa menghilangkan histori maupun item
        $this->cancellationService->cancelSale($posted->id, 'Batal cek delete guard', $this->bendahara);

        $this->actingAs($this->bendahara)
            ->deleteJson(route('sales.destroy', $posted->id))
            ->assertStatus(409)
            ->assertJsonPath('error_type', 'state_conflict');

        $this->assertDatabaseHas('sales', ['id' => $posted->id, 'status' => 'cancelled']);
        $this->assertSame(2, $posted->items()->count());
        $this->assertSame(2, StockMutation::where('reference_number', $posted->sale_number)->count());
    }

    public function test_lifecycle_script_enforces_safe_dom_and_double_submit_protection(): void
    {
        $lifecycleJs = file_get_contents(resource_path('js/sales/lifecycle-actions.js'));

        $this->assertNotFalse($lifecycleJs);
        $this->assertStringNotContainsString('innerHTML', $lifecycleJs);
        $this->assertStringContainsString('submitting', $lifecycleJs);
        $this->assertStringContainsString('btnConfirmPost', $lifecycleJs);
        $this->assertStringContainsString('btnConfirmCancel', $lifecycleJs);
        $this->assertStringContainsString('btnConfirmDeleteDraft', $lifecycleJs);
    }
}

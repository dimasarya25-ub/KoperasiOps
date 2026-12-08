<?php

namespace Tests\Feature\Master;

use App\Exceptions\CannotDeleteProductWithMutationsException;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMutation;
use App\Models\Unit;
use App\Models\User;
use App\Models\WorkUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProductTest extends TestCase
{
    use RefreshDatabase;

    protected User $bendahara;
    protected Category $category;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bendahara = User::factory()->create();
        $this->category = Category::create(['name' => 'Minuman']);
        $this->unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
    }

    public function test_guest_cannot_access_products(): void
    {
        $response = $this->get(route('master.products.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_bendahara_can_view_product_list(): void
    {
        Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Teh Kotak 200ml',
            'type' => 'goods',
            'min_stock' => 20,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->get(route('master.products.index'));

        $response->assertStatus(200);
        $response->assertSee('Teh Kotak 200ml');
        $response->assertSee('Barang Fisik');
    }

    public function test_bendahara_can_create_goods_product_with_min_stock(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'code' => 'PRD-AQUA-GLN',
                'name' => 'Aqua Galon 19L',
                'type' => 'goods',
                'min_stock' => '10',
                'description' => 'Air mineral galon',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.products.index'));
        $this->assertDatabaseHas('products', [
            'code' => 'PRD-AQUA-GLN',
            'name' => 'Aqua Galon 19L',
            'type' => 'goods',
            'min_stock' => 10,
        ]);
    }

    public function test_creating_service_product_forces_min_stock_to_null(): void
    {
        $serviceCategory = Category::create(['name' => 'Jasa Layanan']);
        $sheetUnit = Unit::create(['name' => 'Lembar', 'symbol' => 'lbr']);

        // Even if a number is passed for min_stock on a service item, it MUST become null
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => $serviceCategory->id,
                'unit_id' => $sheetUnit->id,
                'code' => 'JSA-FCOPY',
                'name' => 'Jasa Fotocopy A4',
                'type' => 'service',
                'min_stock' => '50',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.products.index'));

        $product = Product::where('code', 'JSA-FCOPY')->first();
        $this->assertNotNull($product);
        $this->assertEquals('service', $product->type);
        $this->assertNull($product->min_stock);
        $this->assertTrue($product->isService());
        $this->assertFalse($product->isGoods());
    }

    public function test_goods_product_requires_min_stock(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'name' => 'Kopi Sachet',
                'type' => 'goods',
                'min_stock' => '', // missing
            ]);

        $response->assertSessionHasErrors(['min_stock']);
    }

    public function test_product_validation_requires_valid_foreign_keys(): void
    {
        $response = $this->actingAs($this->bendahara)
            ->post(route('master.products.store'), [
                'category_id' => 9999, // non-existent
                'unit_id' => 9999,     // non-existent
                'name' => 'Barang Palsu',
                'type' => 'goods',
                'min_stock' => 5,
            ]);

        $response->assertSessionHasErrors(['category_id', 'unit_id']);
    }

    public function test_bendahara_can_update_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Le Minerale 600ml',
            'type' => 'goods',
            'min_stock' => 15,
        ]);

        $response = $this->actingAs($this->bendahara)
            ->put(route('master.products.update', $product), [
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'name' => 'Le Minerale 600ml (Kemasan Baru)',
                'type' => 'goods',
                'min_stock' => '25',
                'is_active' => '1',
            ]);

        $response->assertRedirect(route('master.products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Le Minerale 600ml (Kemasan Baru)',
            'min_stock' => 25,
        ]);
    }

    public function test_bendahara_can_soft_delete_and_restore_product(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'name' => 'Produk Akan Dihapus',
            'type' => 'goods',
            'min_stock' => 0,
        ]);

        $deleteResponse = $this->actingAs($this->bendahara)
            ->delete(route('master.products.destroy', $product));

        $deleteResponse->assertRedirect(route('master.products.index'));
        $this->assertSoftDeleted('products', ['id' => $product->id]);

        $restoreResponse = $this->actingAs($this->bendahara)
            ->post(route('master.products.restore', $product->id));

        $restoreResponse->assertRedirect(route('master.products.trash'));
        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_guest_cannot_force_delete_product_and_active_product_cannot_bypass_trash(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'PRD-AKTIF',
            'name'        => 'Produk Masih Aktif',
            'type'        => 'goods',
            'min_stock'   => 1,
        ]);

        // Guest ditolak
        $this->delete(route('master.products.force-destroy', $product->id))
            ->assertRedirect(route('login'));

        // Produk yang belum masuk trash ditolak (404)
        $this->actingAs($this->bendahara)
            ->delete(route('master.products.force-destroy', $product->id))
            ->assertNotFound();

        $this->assertDatabaseHas('products', ['id' => $product->id, 'deleted_at' => null]);
    }

    public function test_dummy_trashed_product_without_relations_can_be_permanently_deleted_and_cannot_be_restored(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'DUMMY-DEL-01',
            'name'        => 'Produk Dummy Aman Dihapus',
            'type'        => 'service',
            'min_stock'   => null,
        ]);

        // 1. Soft delete terlebih dahulu
        $this->actingAs($this->bendahara)
            ->delete(route('master.products.destroy', $product))
            ->assertRedirect(route('master.products.index'));

        // 2. Halaman trash menampilkan Pulihkan, Hapus Permanen, dan peringatan eksplisit
        $trashPage = $this->actingAs($this->bendahara)
            ->get(route('master.products.trash'));
        $trashPage->assertOk();
        $trashPage->assertSee('Produk Dummy Aman Dihapus');
        $trashPage->assertSee('Pulihkan');
        $trashPage->assertSee('Hapus Permanen');
        $trashPage->assertSee('Tindakan ini tidak dapat dipulihkan');

        // 3. Hapus permanen melalui endpoint
        $forceResponse = $this->actingAs($this->bendahara)
            ->delete(route('master.products.force-destroy', $product->id));

        $forceResponse->assertRedirect(route('master.products.trash'));
        $forceResponse->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);

        // 4. Produk yang sudah dihapus permanen tidak bisa dipulihkan lagi
        $this->actingAs($this->bendahara)
            ->post(route('master.products.restore', $product->id))
            ->assertNotFound();
    }

    public function test_product_with_sale_transaction_history_cannot_be_permanently_deleted_and_keeps_history_intact(): void
    {
        $service = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'SRV-HIST-01',
            'name'        => 'Jasa Cetak Historis',
            'type'        => 'service',
            'min_stock'   => null,
        ]);

        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $workUnit = WorkUnit::create(['branch_id' => $branch->id, 'name' => 'Umum', 'code' => 'UM-01', 'is_active' => true]);

        $sale = Sale::create([
            'sale_number'              => 'BON-HIST-0001',
            'transaction_type'         => 'bon',
            'branch_id'                => $branch->id,
            'work_unit_id'             => $workUnit->id,
            'pic_name'                 => 'PIC Uji',
            'transaction_date'         => '2026-12-01',
            'transaction_at'           => '2026-12-01 10:00:00',
            'status'                   => 'posted',
            'billing_status'           => 'unbilled',
            'total_selling_amount'     => '50000.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '5000.00',
            'created_by'               => $this->bendahara->id,
            'posted_by'                => $this->bendahara->id,
            'posted_at'                => now(),
        ]);

        $saleItem = SaleItem::create([
            'sale_id'                    => $sale->id,
            'product_id'                 => $service->id,
            'unit_id'                    => $this->unit->id,
            'item_type'                  => 'service',
            'item_name_snapshot'         => $service->name,
            'item_code_snapshot'         => $service->code,
            'unit_name_snapshot'         => $this->unit->name,
            'quantity'                   => 2,
            'selling_price'              => '25000.00',
            'cooperative_price'          => null,
            'fee_amount'                 => '2500.00',
            'subtotal_selling_price'     => '50000.00',
            'subtotal_cooperative_price' => null,
            'subtotal_fee'               => '5000.00',
            'billing_status'             => 'unbilled',
        ]);

        // Soft delete biasa juga ikut terblokir karena sudah memiliki referensi SaleItem
        $this->actingAs($this->bendahara)
            ->delete(route('master.products.destroy', $service))
            ->assertRedirect(route('master.products.index'))
            ->assertSessionHas('error');

        // Simulasikan produk tersebut sudah berada di kotak sampah (mis. data lama sebelum guard SaleItem)
        DB::table('products')->where('id', $service->id)->update(['deleted_at' => now()]);

        $trashView = $this->actingAs($this->bendahara)->get(route('master.products.trash'));
        $trashView->assertOk();
        $trashView->assertSee('Memiliki Riwayat (1)');

        // Upaya hapus permanen via HTTP wajib diblokir dengan alasan yang jelas
        $forceResponse = $this->actingAs($this->bendahara)
            ->delete(route('master.products.force-destroy', $service->id));

        $forceResponse->assertRedirect(route('master.products.trash'));
        $forceResponse->assertSessionHas('error');

        // Bukti data produk & transaksi historis tetap utuh 100%
        $this->assertDatabaseHas('products', ['id' => $service->id]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id, 'sale_number' => 'BON-HIST-0001']);
        $this->assertDatabaseHas('sale_items', ['id' => $saleItem->id, 'product_id' => $service->id, 'sale_id' => $sale->id]);

        // Upaya hapus permanen langsung lewat Eloquent model juga terblokir
        $this->expectException(CannotDeleteProductWithMutationsException::class);
        Product::onlyTrashed()->findOrFail($service->id)->forceDelete();
    }

    public function test_product_with_stock_mutation_history_cannot_be_permanently_deleted(): void
    {
        $goods = Product::create([
            'category_id' => $this->category->id,
            'unit_id'     => $this->unit->id,
            'code'        => 'GDS-HIST-01',
            'name'        => 'Kertas Historis',
            'type'        => 'goods',
            'min_stock'   => 5,
        ]);

        $mutation = StockMutation::create([
            'product_id'     => $goods->id,
            'unit_id'        => $this->unit->id,
            'mutation_type'  => 'initial_stock',
            'direction'      => 'in',
            'quantity'       => 10,
            'status'         => 'posted',
            'transaction_at' => now(),
            'posted_at'      => now(),
            'posted_by'      => $this->bendahara->id,
            'created_by'     => $this->bendahara->id,
        ]);

        DB::table('products')->where('id', $goods->id)->update(['deleted_at' => now()]);

        $forceResponse = $this->actingAs($this->bendahara)
            ->delete(route('master.products.force-destroy', $goods->id));

        $forceResponse->assertRedirect(route('master.products.trash'));
        $forceResponse->assertSessionHas('error');

        $this->assertDatabaseHas('products', ['id' => $goods->id]);
        $this->assertDatabaseHas('stock_mutations', ['id' => $mutation->id, 'product_id' => $goods->id]);
    }
}


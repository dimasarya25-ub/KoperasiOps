<?php

namespace Tests\Feature\Sales;

use App\Http\Requests\Sales\CancelSaleRequest;
use App\Http\Requests\Sales\PostSaleRequest;
use App\Http\Requests\Sales\StoreSaleDraftRequest;
use App\Http\Requests\Sales\StoreSaleItemRequest;
use App\Http\Requests\Sales\UpdateSaleDraftRequest;
use App\Http\Requests\Sales\UpdateSaleItemRequest;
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
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleFormRequestTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Memvalidasi FormRequest langsung dengan container Laravel dan mengembalikan instance valid atau null jika gagal.
     *
     * @param  class-string<\Illuminate\Foundation\Http\FormRequest>  $requestClass
     * @param  array<string, mixed>  $data
     * @return array{passed: bool, errors: array<string, array<int, string>>, request: \Illuminate\Foundation\Http\FormRequest}
     */
    private function validateRequest(string $requestClass, array $data, string $method = 'POST'): array
    {
        $base = Request::create('/sales-test', $method, $data);
        $formRequest = $requestClass::createFrom($base);
        $formRequest->setContainer($this->app)->setRedirector($this->app->make('redirect'));

        try {
            $formRequest->validateResolved();

            return [
                'passed'  => true,
                'errors'  => [],
                'request' => $formRequest,
            ];
        } catch (ValidationException $e) {
            return [
                'passed'  => false,
                'errors'  => $e->errors(),
                'request' => $formRequest,
            ];
        }
    }

    public function test_store_sale_draft_accepts_valid_payloads_including_nullable_transaction_at_and_datetime_local(): void
    {
        // 1. Draft minimal tanpa transaction_at & tanpa items
        $resMinimal = $this->validateRequest(StoreSaleDraftRequest::class, [
            'transaction_date' => '2026-11-25',
            'notes'            => 'Draft parsial awal',
        ]);
        $this->assertTrue($resMinimal['passed']);
        $this->assertSame([
            'transaction_date' => '2026-11-25',
            'notes'            => 'Draft parsial awal',
        ], $resMinimal['request']->servicePayload());

        // 2. Draft dengan transaction_at = null eksplisit & items lengkap
        $resFull = $this->validateRequest(StoreSaleDraftRequest::class, [
            'transaction_date'    => '2026-11-25',
            'transaction_at'      => null,
            'physical_bon_number' => 'BON-FISIK-01',
            'branch_id'           => 1,
            'work_unit_id'        => 2,
            'pic_name'            => 'Siti Aminah',
            'items'               => [
                [
                    'product_id'        => 10,
                    'quantity'          => '5',
                    'selling_price'     => '5000.00',
                    'cooperative_price' => '0.00',
                    'notes'             => 'Item pertama',
                ],
                [
                    'product_id'        => 11,
                    'quantity'          => 2,
                    'selling_price'     => '1500.5',
                    'cooperative_price' => '1000',
                ],
            ],
        ]);
        $this->assertTrue($resFull['passed']);

        // 3. Draft dengan HTML datetime-local (dengan dan tanpa detik)
        foreach (['2026-11-25T14:30', '2026-11-25T14:30:45', '2026-11-25 14:30', '2026-11-25 14:30:45'] as $validAt) {
            $res = $this->validateRequest(StoreSaleDraftRequest::class, [
                'transaction_date' => '2026-11-25',
                'transaction_at'   => $validAt,
            ]);
            $this->assertTrue($res['passed'], "Draft must accept valid datetime '{$validAt}'.");
        }
    }

    public function test_date_and_datetime_rules_reject_date_only_relative_invalid_and_timezone_suffix(): void
    {
        $badDates = ['today', 'tomorrow', 'yesterday', '2026-02-30', '25-11-2026', '2026-11-25 10:00:00', ''];
        foreach ($badDates as $badDate) {
            $res = $this->validateRequest(StoreSaleDraftRequest::class, [
                'transaction_date' => $badDate,
            ]);
            $this->assertFalse($res['passed'], "Draft must reject transaction_date='{$badDate}'.");
            $this->assertArrayHasKey('transaction_date', $res['errors']);
        }

        $badDateTimes = [
            '2026-11-25',
            '',
            '   ',
            'today',
            'tomorrow',
            'yesterday',
            'now',
            '2026-02-30T10:00',
            '2026-11-25T25:00',
            '25-11-2026 10:00:00',
            '2026-11-25T10:00:00Z',
            '2026-11-25T10:00:00+07:00',
        ];
        foreach ($badDateTimes as $badAt) {
            $resDraft = $this->validateRequest(StoreSaleDraftRequest::class, [
                'transaction_date' => '2026-11-25',
                'transaction_at'   => $badAt,
            ]);
            $this->assertFalse($resDraft['passed'], "Draft must reject transaction_at='{$badAt}'.");
            $this->assertArrayHasKey('transaction_at', $resDraft['errors']);

            $resPost = $this->validateRequest(PostSaleRequest::class, [
                'branch_id'        => 1,
                'work_unit_id'     => 1,
                'pic_name'         => 'Budi',
                'transaction_date' => '2026-11-25',
                'transaction_at'   => $badAt,
            ]);
            $this->assertFalse($resPost['passed'], "Post must reject transaction_at='{$badAt}'.");
            $this->assertArrayHasKey('transaction_at', $resPost['errors']);
        }
    }

    public function test_post_sale_requires_transaction_at_and_matching_calendar_date_in_asia_jakarta(): void
    {
        // Null/omitted transaction_at ditolak saat posting
        $missingAt = $this->validateRequest(PostSaleRequest::class, [
            'branch_id'        => 1,
            'work_unit_id'     => 1,
            'pic_name'         => 'Budi',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => null,
        ]);
        $this->assertFalse($missingAt['passed']);
        $this->assertArrayHasKey('transaction_at', $missingAt['errors']);

        // Whitespace pic_name ditolak
        $blankPic = $this->validateRequest(PostSaleRequest::class, [
            'branch_id'        => 1,
            'work_unit_id'     => 1,
            'pic_name'         => '   ',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T10:00',
        ]);
        $this->assertFalse($blankPic['passed']);
        $this->assertArrayHasKey('pic_name', $blankPic['errors']);

        // Tanggal kalender transaction_at tidak cocok dengan transaction_date
        $mismatched = $this->validateRequest(PostSaleRequest::class, [
            'branch_id'        => 1,
            'work_unit_id'     => 1,
            'pic_name'         => 'Budi',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-26T00:30',
        ]);
        $this->assertFalse($mismatched['passed']);
        $this->assertArrayHasKey('transaction_at', $mismatched['errors']);

        // Dini hari 00:00 & 02:30 WIB pada tanggal yang sama diterima tanpa pergeseran tanggal
        foreach (['2026-11-25T00:00', '2026-11-25T02:30', '2026-11-25T23:59'] as $sameDayWib) {
            $ok = $this->validateRequest(PostSaleRequest::class, [
                'branch_id'        => 1,
                'work_unit_id'     => 1,
                'pic_name'         => 'Budi',
                'transaction_date' => '2026-11-25',
                'transaction_at'   => $sameDayWib,
            ]);
            $this->assertTrue($ok['passed'], "Post must accept WIB same-day '{$sameDayWib}'.");
        }
    }

    public function test_financial_and_items_structure_validation_rules(): void
    {
        $invalidQuantities = [0, -1, 1.5, '1.5', 'abc', true, null];
        foreach ($invalidQuantities as $badQty) {
            $res = $this->validateRequest(StoreSaleItemRequest::class, [
                'product_id'        => 1,
                'quantity'          => $badQty,
                'selling_price'     => '5000.00',
                'cooperative_price' => '3000.00',
            ]);
            $this->assertFalse($res['passed'], 'Quantity must reject invalid value: ' . var_export($badQty, true));
            $this->assertArrayHasKey('quantity', $res['errors']);
        }

        $invalidSellingPrices = ['0.00', '-100.00', '5000.123', 5000.5, '1e5', 'abc', '10000000000000.00', null, ''];
        foreach ($invalidSellingPrices as $badSell) {
            $res = $this->validateRequest(StoreSaleItemRequest::class, [
                'product_id'        => 1,
                'quantity'          => 2,
                'selling_price'     => $badSell,
                'cooperative_price' => '3000.00',
            ]);
            $this->assertFalse($res['passed'], 'selling_price must reject invalid value.');
            $this->assertArrayHasKey('selling_price', $res['errors']);
        }

        // cooperative_price NULL atau negatif atau >2 desimal atau float ditolak
        foreach ([null, '', '-0.01', '3000.999', 3000.25, '10000000000000.00'] as $badCoop) {
            $res = $this->validateRequest(StoreSaleItemRequest::class, [
                'product_id'        => 1,
                'quantity'          => 2,
                'selling_price'     => '5000.00',
                'cooperative_price' => $badCoop,
            ]);
            $this->assertFalse($res['passed'], 'cooperative_price must reject null/invalid value.');
            $this->assertArrayHasKey('cooperative_price', $res['errors']);
        }

        // items bukan array ditolak
        foreach (['bukan-array', 123, true, null] as $badItems) {
            $res = $this->validateRequest(StoreSaleDraftRequest::class, [
                'transaction_date' => '2026-11-25',
                'items'            => $badItems,
            ]);
            $this->assertFalse($res['passed']);
            $this->assertArrayHasKey('items', $res['errors']);
        }

        // Struktur items tidak lengkap atau duplikat product_id ditolak
        $incompleteItem = $this->validateRequest(StoreSaleDraftRequest::class, [
            'transaction_date' => '2026-11-25',
            'items'            => [
                ['product_id' => 1, 'quantity' => 2],
            ],
        ]);
        $this->assertFalse($incompleteItem['passed']);
        $this->assertArrayHasKey('items.0.selling_price', $incompleteItem['errors']);
        $this->assertArrayHasKey('items.0.cooperative_price', $incompleteItem['errors']);

        $duplicateItems = $this->validateRequest(StoreSaleDraftRequest::class, [
            'transaction_date' => '2026-11-25',
            'items'            => [
                ['product_id' => 5, 'quantity' => 1, 'selling_price' => '5000.00', 'cooperative_price' => '3000.00'],
                ['product_id' => 5, 'quantity' => 2, 'selling_price' => '5000.00', 'cooperative_price' => '3000.00'],
            ],
        ]);
        $this->assertFalse($duplicateItems['passed']);
        $this->assertArrayHasKey('items.0.product_id', $duplicateItems['errors']);
    }

    public function test_sensitive_lifecycle_and_computed_fields_are_prohibited_across_requests(): void
    {
        $sensitiveFields = [
            'transaction_type'           => 'direct',
            'status'                     => 'posted',
            'sale_number'                => 'BON-202611-9999',
            'billing_status'             => 'billed',
            'posted_at'                  => '2026-11-25 10:00:00',
            'posted_by'                  => 1,
            'cancelled_at'               => '2026-11-25 11:00:00',
            'cancelled_by'               => 1,
            'cancellation_reason'        => 'Bypass',
            'total_selling_amount'       => '999999.00',
            'total_cooperative_amount'   => '888888.00',
            'total_fee_amount'           => '111111.00',
        ];

        foreach ($sensitiveFields as $field => $value) {
            $resDraft = $this->validateRequest(StoreSaleDraftRequest::class, [
                'transaction_date' => '2026-11-25',
                $field             => $value,
            ]);
            $this->assertFalse($resDraft['passed'], "StoreSaleDraftRequest must prohibit '{$field}'.");
            $this->assertArrayHasKey($field, $resDraft['errors']);

            $resPost = $this->validateRequest(PostSaleRequest::class, [
                'branch_id'        => 1,
                'work_unit_id'     => 1,
                'pic_name'         => 'Budi',
                'transaction_date' => '2026-11-25',
                'transaction_at'   => '2026-11-25T10:00',
                $field             => $value,
            ]);
            $this->assertFalse($resPost['passed'], "PostSaleRequest must prohibit '{$field}'.");
            $this->assertArrayHasKey($field, $resPost['errors']);
        }

        // Nested item snapshot/computed fields juga dilarang
        $nestedForbidden = $this->validateRequest(StoreSaleDraftRequest::class, [
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'             => 1,
                    'quantity'               => 2,
                    'selling_price'          => '5000.00',
                    'cooperative_price'      => '3000.00',
                    'stock_mutation_id'      => 99,
                    'subtotal_selling_price' => '1.00',
                    'billing_status'         => 'billed',
                ],
            ],
        ]);
        $this->assertFalse($nestedForbidden['passed']);
        $this->assertArrayHasKey('items.0.stock_mutation_id', $nestedForbidden['errors']);
        $this->assertArrayHasKey('items.0.subtotal_selling_price', $nestedForbidden['errors']);
        $this->assertArrayHasKey('items.0.billing_status', $nestedForbidden['errors']);
    }

    public function test_update_draft_update_item_and_cancel_requests_validate_correctly(): void
    {
        // UpdateSaleDraftRequest partial payload & explicit null transaction_at
        $updOk = $this->validateRequest(UpdateSaleDraftRequest::class, [
            'transaction_at' => null,
            'notes'          => 'Catatan diperbarui',
        ], 'PUT');
        $this->assertTrue($updOk['passed']);
        $this->assertSame([
            'transaction_at' => null,
            'notes'          => 'Catatan diperbarui',
        ], $updOk['request']->servicePayload());

        // UpdateSaleItemRequest partial quantity only
        $updItemOk = $this->validateRequest(UpdateSaleItemRequest::class, [
            'quantity' => 10,
        ], 'PUT');
        $this->assertTrue($updItemOk['passed']);
        $this->assertSame(['quantity' => 10], $updItemOk['request']->servicePayload());

        // UpdateSaleItemRequest menolak cooperative_price => null bila disertakan
        $updItemNullCoop = $this->validateRequest(UpdateSaleItemRequest::class, [
            'cooperative_price' => null,
        ], 'PUT');
        $this->assertFalse($updItemNullCoop['passed']);
        $this->assertArrayHasKey('cooperative_price', $updItemNullCoop['errors']);

        // CancelSaleRequest valid, whitespace ditolak, status dilarang
        $cancelBlank = $this->validateRequest(CancelSaleRequest::class, [
            'cancellation_reason' => "   \t  ",
        ]);
        $this->assertFalse($cancelBlank['passed']);
        $this->assertArrayHasKey('cancellation_reason', $cancelBlank['errors']);

        $cancelStatus = $this->validateRequest(CancelSaleRequest::class, [
            'cancellation_reason' => 'Batal transaksi',
            'status'              => 'cancelled',
        ]);
        $this->assertFalse($cancelStatus['passed']);
        $this->assertArrayHasKey('status', $cancelStatus['errors']);

        $cancelOk = $this->validateRequest(CancelSaleRequest::class, [
            'cancellation_reason' => '  Salah input unit kerja  ',
        ]);
        $this->assertTrue($cancelOk['passed']);
        $this->assertSame('Salah input unit kerja', $cancelOk['request']->cancellationReason());
    }

    public function test_validated_form_request_payloads_integrate_end_to_end_with_domain_services(): void
    {
        $user = User::factory()->create();
        $branch = Branch::create(['name' => 'KCU Tulungagung', 'code' => 'KCU-TA', 'is_active' => true]);
        $workUnit = WorkUnit::create([
            'branch_id' => $branch->id,
            'name'      => 'Frontliner',
            'code'      => 'FL-01',
            'pic_name'  => 'Siti Aminah',
            'is_active' => true,
        ]);
        $category = Category::create(['name' => 'ATK']);
        $unit = Unit::create(['name' => 'Rim', 'symbol' => 'rim']);
        $product = Product::create([
            'category_id' => $category->id,
            'unit_id'     => $unit->id,
            'code'        => 'ATK-01',
            'name'        => 'Kertas HVS A4',
            'type'        => 'goods',
            'min_stock'   => 5,
            'is_active'   => true,
        ]);

        app(StockMutationService::class)->postSingleMutation([
            'product_id'       => $product->id,
            'direction'        => 'in',
            'mutation_type'    => 'initial_stock',
            'quantity'         => 20,
            'reference_number' => 'INIT-01',
            'transaction_at'   => '2026-11-01 08:00:00',
        ], $user);

        // 1. Create Draft via StoreSaleDraftRequest
        $storeReq = $this->validateRequest(StoreSaleDraftRequest::class, [
            'transaction_date' => '2026-11-25',
            'items'            => [
                [
                    'product_id'        => $product->id,
                    'quantity'          => '4',
                    'selling_price'     => '55000.00',
                    'cooperative_price' => '50000.00',
                ],
            ],
        ]);
        $this->assertTrue($storeReq['passed']);

        $draftService = app(SaleDraftService::class);
        $draft = $draftService->createDraft($storeReq['request']->servicePayload(), $user);
        $this->assertSame('draft', $draft->status);
        $this->assertSame('220000.00', $draft->total_selling_amount);

        // 2. Post Sale via PostSaleRequest (HTML datetime-local WIB)
        $postReq = $this->validateRequest(PostSaleRequest::class, [
            'branch_id'        => $branch->id,
            'work_unit_id'     => $workUnit->id,
            'pic_name'         => 'Siti Aminah',
            'transaction_date' => '2026-11-25',
            'transaction_at'   => '2026-11-25T14:30',
        ]);
        $this->assertTrue($postReq['passed']);

        $posted = app(SalePostingService::class)->postSale($draft->id, $postReq['request']->servicePayload(), $user);
        $this->assertSame('posted', $posted->status);
        $this->assertSame('BON-202611-0001', $posted->sale_number);
        $this->assertSame('2026-11-25 14:30:00', $posted->transaction_at->format('Y-m-d H:i:s'));
        $this->assertSame(16, app(StockService::class)->getCurrentStock($product->id));

        // 3. Cancel Sale via CancelSaleRequest
        $cancelReq = $this->validateRequest(CancelSaleRequest::class, [
            'cancellation_reason' => 'Revisi permintaan unit',
        ]);
        $this->assertTrue($cancelReq['passed']);

        $cancelled = app(SaleCancellationService::class)->cancelSale(
            $posted->id,
            $cancelReq['request']->cancellationReason(),
            $user
        );
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame(20, app(StockService::class)->getCurrentStock($product->id));
    }
}


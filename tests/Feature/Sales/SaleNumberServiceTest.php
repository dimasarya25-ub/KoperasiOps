<?php

namespace Tests\Feature\Sales;

use App\Models\SaleNumberSequence;
use App\Services\SaleNumberService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class SaleNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    private SaleNumberService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SaleNumberService();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_normal_sequence_increments_and_formats_bon_number_correctly(): void
    {
        $first = $this->service->generateNextNumber('bon', '2026-11-05');
        $second = $this->service->generateNextNumber('bon', Carbon::parse('2026-11-25'));
        $third = $this->service->generateNextNumber('bon', '2026-11-30');

        $this->assertSame('BON-202611-0001', $first);
        $this->assertSame('BON-202611-0002', $second);
        $this->assertSame('BON-202611-0003', $third);

        $this->assertSame(1, SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202611')->count());
        $this->assertSame(
            3,
            SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202611')->value('current_sequence')
        );
    }

    public function test_period_isolation_separates_counters_across_months_and_uses_transaction_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00'));

        $nov1 = $this->service->generateNextNumber('bon', '2026-11-29');
        $nov2 = $this->service->generateNextNumber('bon', '2026-11-30');
        $dec1 = $this->service->generateNextNumber('bon', '2026-12-01');
        $historical = $this->service->generateNextNumber('bon', '2025-05-10');

        $this->assertSame('BON-202611-0001', $nov1);
        $this->assertSame('BON-202611-0002', $nov2);
        $this->assertSame('BON-202612-0001', $dec1);
        $this->assertSame('BON-202505-0001', $historical);

        $this->assertSame(2, SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202611')->value('current_sequence'));
        $this->assertSame(1, SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202612')->value('current_sequence'));
        $this->assertSame(1, SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202505')->value('current_sequence'));
    }

    public function test_transaction_type_isolation_separates_bon_and_direct_sequences(): void
    {
        $bon1 = $this->service->generateNextNumber('bon', '2026-11-25');
        $direct1 = $this->service->generateNextNumber('direct', '2026-11-25');
        $bon2 = $this->service->generateNextNumber('bon', '2026-11-25');

        $this->assertSame('BON-202611-0001', $bon1);
        $this->assertSame('SLS-202611-0001', $direct1);
        $this->assertSame('BON-202611-0002', $bon2);

        $this->assertSame(2, SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202611')->value('current_sequence'));
        $this->assertSame(1, SaleNumberSequence::where('transaction_type', 'direct')->where('period', '202611')->value('current_sequence'));
    }

    public function test_atomicity_rolls_back_sequence_increment_when_outer_transaction_fails(): void
    {
        $first = $this->service->generateNextNumber('bon', '2026-11-25');
        $this->assertSame('BON-202611-0001', $first);

        try {
            DB::transaction(function () {
                $second = $this->service->generateNextNumber('bon', '2026-11-25');
                $this->assertSame('BON-202611-0002', $second);

                throw new RuntimeException('Simulasi kegagalan posting.');
            });
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan posting.', $e->getMessage());
        }

        // Sequence harus tetap di 1 karena transaksi gagal di-rollback
        $this->assertSame(
            1,
            SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202611')->value('current_sequence')
        );

        $nextAfterRollback = $this->service->generateNextNumber('bon', '2026-11-25');
        $this->assertSame('BON-202611-0002', $nextAfterRollback);
    }

    public function test_service_does_not_open_nested_transaction_or_commit_manually(): void
    {
        $levelBefore = DB::transactionLevel();

        $this->service->generateNextNumber('bon', '2026-11-25');

        $this->assertSame($levelBefore, DB::transactionLevel());
    }

    public function test_sequence_past_four_digits_expands_without_artificial_cap(): void
    {
        SaleNumberSequence::create([
            'transaction_type' => 'bon',
            'period'           => '202611',
            'current_sequence' => 9999,
        ]);

        $next = $this->service->generateNextNumber('bon', '2026-11-25');

        $this->assertSame('BON-202611-10000', $next);
        $this->assertSame(
            10000,
            SaleNumberSequence::where('transaction_type', 'bon')->where('period', '202611')->value('current_sequence')
        );
    }

    public function test_unique_constraint_prevents_duplicate_sequence_rows(): void
    {
        $this->service->generateNextNumber('bon', '2026-11-25');

        $this->expectException(QueryException::class);

        SaleNumberSequence::create([
            'transaction_type' => 'bon',
            'period'           => '202611',
            'current_sequence' => 0,
        ]);
    }

    public function test_invalid_transaction_type_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->generateNextNumber('invoice', '2026-11-25');
    }

    public function test_empty_transaction_date_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->generateNextNumber('bon', '   ');
    }

    public function test_invalid_calendar_date_throws_invalid_argument_exception(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->generateNextNumber('bon', '2026-02-30');
    }
}


<?php

namespace Tests\Unit;

use App\Exceptions\ActiveTransactionRequiredException;
use App\Services\SaleNumberService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleNumberServiceContractTest extends TestCase
{
    public function test_calling_generate_next_number_without_active_transaction_throws_exception(): void
    {
        $this->assertSame(0, DB::transactionLevel());

        $service = new SaleNumberService();

        $this->expectException(ActiveTransactionRequiredException::class);

        $service->generateNextNumber('bon', '2026-11-25');
    }
}


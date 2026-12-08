<?php

namespace Tests\Unit;

use App\Exceptions\ActiveTransactionRequiredException;
use App\Services\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DocumentNumberServiceContractTest extends TestCase
{
    public function test_calling_claim_manual_number_without_active_transaction_throws_exception(): void
    {
        $this->assertSame(0, DB::transactionLevel());

        $service = new DocumentNumberService();

        $this->expectException(ActiveTransactionRequiredException::class);

        $service->claimManualNumber('invoice', 2027, '001');
    }

    public function test_legacy_generate_next_number_without_active_transaction_still_throws_exception(): void
    {
        $this->assertSame(0, DB::transactionLevel());

        $service = new DocumentNumberService();

        $this->expectException(ActiveTransactionRequiredException::class);

        $service->generateNextNumber('invoice', 'ksc_billing', 'TEST');
    }
}

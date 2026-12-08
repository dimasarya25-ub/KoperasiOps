<?php

namespace Tests\Feature\Billing;

use App\Exceptions\DuplicateDocumentNumberException;
use App\Exceptions\InvalidDocumentSequenceException;
use App\Models\Branch;
use App\Models\DocumentNumberRegistry;
use App\Models\DocumentNumberSequence;
use App\Models\Invoice;
use App\Models\User;
use App\Services\DocumentNumberService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class DocumentNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DocumentNumberService $service;
    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(DocumentNumberService::class);
        $this->user = User::factory()->create();
    }

    public function test_accepts_valid_three_digit_manual_numbers_including_skipped_gaps(): void
    {
        $reg1 = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '001', null, $this->user));
        $reg5 = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '005', null, $this->user));
        $reg999 = DB::transaction(fn () => $this->service->claimManualNumber('cover_letter', 2027, '999', null, $this->user));

        $this->assertSame('TLA/KSC/001', $reg1->formatted_number);
        $this->assertSame('001', $reg1->sequence_code);
        $this->assertSame('TLA/KSC/005', $reg5->formatted_number);
        $this->assertSame('TLA/KSC/999', $reg999->formatted_number);

        // Pastikan 002 tidak wajib berurutan & masih dapat diisi menyusul
        $reg2 = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '002', null, $this->user));
        $this->assertSame('TLA/KSC/002', $reg2->formatted_number);
    }

    public function test_rejects_invalid_manual_number_formats_and_out_of_range_values(): void
    {
        $invalidInputs = [
            '',
            '000',
            '1',
            '05',
            '99',
            '1000',
            '0001',
            'abc',
            '05a',
            '-05',
            ' 005',
            'TLA/KSC/005',
            5,
            null,
        ];

        foreach ($invalidInputs as $bad) {
            try {
                DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, $bad, null, $this->user));
                $this->fail('Invalid manual sequence input should be rejected: ' . var_export($bad, true));
            } catch (InvalidDocumentSequenceException) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_enforces_annual_uniqueness_across_invoice_and_cover_letter_and_allows_year_reset(): void
    {
        // Tahun 2026: pakai 001 untuk invoice
        $inv2026 = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2026, '001', null, $this->user));
        $this->assertSame('TLA/KSC/001', $inv2026->formatted_number);

        // Tahun 2027: boleh reset ke 001 (tidak perlu hapus tabel tahun 2026)
        $inv2027 = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '001', null, $this->user));
        $this->assertSame('TLA/KSC/001', $inv2027->formatted_number);

        // Tahun 2028: boleh reset lagi ke 001
        $inv2028 = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2028, '001', null, $this->user));
        $this->assertSame('TLA/KSC/001', $inv2028->formatted_number);

        // Nota 2027 memakai 005 -> Surat Pengantar 2027 dilarang memakai 005
        DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '005', null, $this->user));

        try {
            DB::transaction(fn () => $this->service->claimManualNumber('cover_letter', 2027, '005', null, $this->user));
            $this->fail('Cover letter reusing Nota number in the same year must fail.');
        } catch (DuplicateDocumentNumberException $e) {
            $this->assertStringContainsString('Nomor TLA/KSC/005 sudah digunakan pada tahun 2027', $e->getMessage());
        }

        // Surat Pengantar 2027 memakai 008 -> Nota 2027 dilarang memakai 008
        DB::transaction(fn () => $this->service->claimManualNumber('cover_letter', 2027, '008', null, $this->user));

        try {
            DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '008', null, $this->user));
            $this->fail('Nota reusing Cover Letter number in the same year must fail.');
        } catch (DuplicateDocumentNumberException $e) {
            $this->assertStringContainsString('Nomor TLA/KSC/008 sudah digunakan pada tahun 2027', $e->getMessage());
        }

        // Registry tahun 2026 tetap tersimpan utuh sebagai arsip
        $this->assertSame(1, DocumentNumberRegistry::where('document_year', 2026)->where('sequence_number', 1)->count());
    }

    public function test_historical_2026_stakeholder_references_are_backfilled_without_126_or_fake_invoices(): void
    {
        $refs = DocumentNumberRegistry::query()
            ->where('document_year', 2026)
            ->orderBy('sequence_number', 'asc')
            ->get()
            ->keyBy('sequence_number');

        foreach ([122, 123, 124, 125, 127, 128, 129] as $num) {
            $this->assertTrue($refs->has($num), "Referensi historis 2026 nomor {$num} wajib terdaftar.");
            $this->assertNull($refs[$num]->invoice_id);
            $this->assertSame('stakeholder_reference_archive', $refs[$num]->source_type);
            $this->assertNotEmpty($refs[$num]->reference_label);
        }

        $this->assertSame('cover_letter', $refs[128]->document_type);
        $this->assertSame('invoice', $refs[122]->document_type);

        // Nomor 126 tidak boleh otomatis ditandai terpakai
        $this->assertFalse($refs->has(126));

        // Tidak ada Invoice palsu dibuat untuk referensi 122..129
        $this->assertSame(0, Invoice::count());

        // Nomor historis 2026 tidak dapat dipakai ulang pada 2026, namun tetap boleh dipakai pada 2027
        try {
            DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2026, '122', null, $this->user));
            $this->fail('Historical 2026 number 122 must not be reusable in 2026.');
        } catch (DuplicateDocumentNumberException) {
            $this->assertTrue(true);
        }

        $reuseIn2027 = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '122', null, $this->user));
        $this->assertSame('TLA/KSC/122', $reuseIn2027->formatted_number);
    }

    public function test_manual_claim_never_touches_legacy_sequence_counter_and_rolls_back_on_error(): void
    {
        $seq = DocumentNumberSequence::create([
            'sequence_key'     => 'ksc_billing',
            'period'           => '2027',
            'current_sequence' => 5,
        ]);

        try {
            DB::transaction(function (): void {
                $this->service->claimManualNumber('invoice', 2027, '010', null, $this->user);
                throw new InvalidArgumentException('Simulated downstream failure');
            });
            $this->fail('Transaction should roll back.');
        } catch (InvalidArgumentException) {
            // Expected
        }

        $this->assertSame(0, DocumentNumberRegistry::where('document_year', 2027)->where('sequence_number', 10)->count());
        $this->assertSame(5, $seq->fresh()->current_sequence);
    }

    public function test_registered_number_is_immutable_and_cannot_be_deleted_via_model(): void
    {
        $reg = DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '015', null, $this->user));

        try {
            $reg->update(['sequence_number' => 16, 'formatted_number' => 'TLA/KSC/016']);
            $this->fail('Modifying registered document number must be blocked.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        try {
            $reg->delete();
            $this->fail('Deleting registered document number must be blocked.');
        } catch (DomainException) {
            $this->assertTrue(true);
        }

        $this->assertSame('TLA/KSC/015', $reg->fresh()->formatted_number);
    }

    public function test_cancelled_invoice_keeps_registered_number_locked_against_reuse(): void
    {
        $branch = Branch::create(['name' => 'KCP Srengat', 'code' => 'KCP-SR', 'is_active' => true]);

        $invoice = Invoice::create([
            'invoice_number'       => 'TLA/KSC/025',
            'document_year'        => 2027,
            'branch_id'            => $branch->id,
            'branch_name_snapshot' => $branch->name,
            'invoice_date'         => '2027-03-10',
            'status'               => 'issued',
            'payment_status'       => 'unpaid',
            'created_by'           => $this->user->id,
            'issued_by'            => $this->user->id,
            'issued_at'            => now(),
        ]);

        DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '025', $invoice->id, $this->user));

        // Simulasikan pembatalan di masa depan (TBD-11): nomor di registry tetap terkunci
        $invoice->status = 'cancelled';
        $invoice->payment_status = null;
        $invoice->cancelled_by = $this->user->id;
        $invoice->cancelled_at = now();
        $invoice->cancellation_reason = 'Uji pembatalan masa depan';
        $invoice->save();

        try {
            DB::transaction(fn () => $this->service->claimManualNumber('invoice', 2027, '025', null, $this->user));
            $this->fail('Number from cancelled invoice must remain locked.');
        } catch (DuplicateDocumentNumberException $e) {
            $this->assertStringContainsString('Nomor TLA/KSC/025 sudah digunakan pada tahun 2027', $e->getMessage());
        }
    }

    public function test_historical_database_invoice_backfill_preserves_original_format_and_avoids_duplicate_registry(): void
    {
        // Simulasikan kondisi sebelum migration 2026_12_02_000002 dijalankan ulang pada DB dengan data historis
        $migration = require database_path('migrations/2026_12_02_000002_update_invoices_for_annual_document_numbering.php');
        $migration->down();

        $branch = Branch::create(['name' => 'KCP Ngunut Hist', 'code' => 'KCP-NG-H', 'is_active' => true]);
        $historicalId = DB::table('invoices')->insertGetId([
            'invoice_number'           => 'Tla./KSC/122',
            'branch_id'                => $branch->id,
            'branch_name_snapshot'     => $branch->name,
            'invoice_date'             => '2026-10-28',
            'status'                   => 'issued',
            'payment_status'           => 'unpaid',
            'total_selling_amount'     => '100000.00',
            'total_cooperative_amount' => null,
            'total_fee_amount'         => '0.00',
            'created_by'               => $this->user->id,
            'issued_by'                => $this->user->id,
            'issued_at'                => now(),
            'created_at'               => now(),
            'updated_at'               => now(),
        ]);

        $migration->up();

        $historicalInvoice = Invoice::findOrFail($historicalId);
        $this->assertSame('Tla./KSC/122', $historicalInvoice->invoice_number);
        $this->assertSame(2026, $historicalInvoice->document_year);

        $reg122 = DocumentNumberRegistry::where('document_year', 2026)->where('sequence_number', 122)->get();
        $this->assertCount(1, $reg122);
        $this->assertSame($historicalInvoice->id, $reg122->first()->invoice_id);
        $this->assertSame('Tla./KSC/122', $reg122->first()->formatted_number);
        $this->assertSame('historical_invoice_backfill', $reg122->first()->source_type);
        $this->assertSame(0, DocumentNumberRegistry::where('document_year', 2026)->where('sequence_number', 126)->count());
    }
}

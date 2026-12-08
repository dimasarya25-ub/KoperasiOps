<?php

namespace Tests\Feature\Billing;

use App\Http\Requests\Billing\AttachInvoiceSalesRequest;
use App\Http\Requests\Billing\DetachInvoiceSaleRequest;
use App\Http\Requests\Billing\FilterInvoiceCandidatesRequest;
use App\Http\Requests\Billing\IssueInvoiceRequest;
use App\Http\Requests\Billing\StoreInvoiceDraftRequest;
use App\Http\Requests\Billing\UpdateInvoiceDraftRequest;
use Illuminate\Routing\Route as IlluminateRoute;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class BillingFormRequestTest extends TestCase
{
    private function validateRequest(string $requestClass, array $payload, array $routeParams = []): \Illuminate\Validation\Validator
    {
        /** @var \Illuminate\Foundation\Http\FormRequest $request */
        $request = $requestClass::create('/billing/test', 'POST', $payload);

        if ($routeParams !== []) {
            $route = new IlluminateRoute(['POST', 'DELETE'], '/billing/invoices/{invoice}/sales/{sale}', fn () => null);
            $route->bind($request);
            foreach ($routeParams as $k => $v) {
                $route->setParameter($k, $v);
            }
            $request->setRouteResolver(fn () => $route);
        }

        if (method_exists($request, 'prepareForValidation')) {
            $ref = new \ReflectionMethod($request, 'prepareForValidation');
            $ref->setAccessible(true);
            $ref->invoke($request);
        }

        $validator = Validator::make($request->all(), $request->rules(), $request->messages());
        if (method_exists($request, 'withValidator')) {
            $request->withValidator($validator);
        }

        return $validator;
    }

    public function test_filter_candidates_request_validates_strict_dates_and_ranges(): void
    {
        $valid = $this->validateRequest(FilterInvoiceCandidatesRequest::class, [
            'branch_id' => 1,
            'date_from' => '2026-11-01',
            'date_to'   => '2026-11-30',
            'per_page'  => 25,
        ]);
        $this->assertFalse($valid->fails());

        $invalidDate = $this->validateRequest(FilterInvoiceCandidatesRequest::class, [
            'date_from' => '2026-02-30',
        ]);
        $this->assertTrue($invalidDate->fails());
        $this->assertArrayHasKey('date_from', $invalidDate->errors()->toArray());

        $invertedRange = $this->validateRequest(FilterInvoiceCandidatesRequest::class, [
            'date_from' => '2026-11-30',
            'date_to'   => '2026-11-01',
        ]);
        $this->assertTrue($invertedRange->fails());
        $this->assertArrayHasKey('date_to', $invertedRange->errors()->toArray());
    }

    public function test_store_draft_request_rejects_prohibited_fields_invalid_dates_and_partial_items(): void
    {
        $valid = $this->validateRequest(StoreInvoiceDraftRequest::class, [
            'branch_id'    => 1,
            'invoice_date' => '2026-11-30',
            'period_start' => '2026-11-01',
            'period_end'   => '2026-11-30',
            'sale_ids'     => [1, 2],
        ]);
        $this->assertFalse($valid->fails());

        $tampered = $this->validateRequest(StoreInvoiceDraftRequest::class, [
            'branch_id'            => 1,
            'invoice_date'         => '2026-11-30',
            'invoice_number'       => 'Tla./KSC/999',
            'status'               => 'issued',
            'total_selling_amount' => '100.00',
            'sale_item_ids'        => [10],
        ]);
        $this->assertTrue($tampered->fails());
        $errors = $tampered->errors()->toArray();
        $this->assertArrayHasKey('invoice_number', $errors);
        $this->assertArrayHasKey('status', $errors);
        $this->assertArrayHasKey('total_selling_amount', $errors);
        $this->assertArrayHasKey('sale_item_ids', $errors);

        $dupSales = $this->validateRequest(StoreInvoiceDraftRequest::class, [
            'branch_id'    => 1,
            'invoice_date' => '2026-11-30',
            'sale_ids'     => [5, 5],
        ]);
        $this->assertTrue($dupSales->fails());
        $this->assertArrayHasKey('sale_ids.1', $dupSales->errors()->toArray());
    }

    public function test_update_attach_detach_and_issue_requests_enforce_strict_rules(): void
    {
        $updateInverted = $this->validateRequest(UpdateInvoiceDraftRequest::class, [
            'period_start' => '2026-12-10',
            'period_end'   => '2026-12-01',
        ]);
        $this->assertTrue($updateInverted->fails());
        $this->assertArrayHasKey('period_end', $updateInverted->errors()->toArray());

        $attachEmpty = $this->validateRequest(AttachInvoiceSalesRequest::class, [
            'sale_ids' => [],
        ]);
        $this->assertTrue($attachEmpty->fails());
        $this->assertArrayHasKey('sale_ids', $attachEmpty->errors()->toArray());

        $detachPartialAttempt = $this->validateRequest(
            DetachInvoiceSaleRequest::class,
            ['sale_item_id' => 99],
            ['invoice' => '1', 'sale' => '2']
        );
        $this->assertTrue($detachPartialAttempt->fails());
        $this->assertArrayHasKey('sale_item_id', $detachPartialAttempt->errors()->toArray());

        $validIssue = $this->validateRequest(IssueInvoiceRequest::class, [
            'sequence_number' => '005',
        ]);
        $this->assertFalse($validIssue->fails());

        foreach (['', '000', '5', '05', '1000', 'abc', 'TLA/KSC/005', 5] as $badSeq) {
            $badIssue = $this->validateRequest(IssueInvoiceRequest::class, [
                'sequence_number' => $badSeq,
            ]);
            $this->assertTrue($badIssue->fails(), 'Invalid sequence_number must fail: ' . var_export($badSeq, true));
            $this->assertArrayHasKey('sequence_number', $badIssue->errors()->toArray());
        }

        $issueTampered = $this->validateRequest(IssueInvoiceRequest::class, [
            'sequence_number'  => '005',
            'invoice_number'   => 'TLA/KSC/005',
            'formatted_number' => 'TLA/KSC/005',
            'document_year'    => 2027,
            'document_type'    => 'cover_letter',
            'payment_status'   => 'paid',
            'sequence_key'     => 'ksc_billing',
            'sequence_period'  => 'OVERRIDE',
        ]);
        $this->assertTrue($issueTampered->fails());
        $this->assertArrayHasKey('invoice_number', $issueTampered->errors()->toArray());
        $this->assertArrayHasKey('formatted_number', $issueTampered->errors()->toArray());
        $this->assertArrayHasKey('document_year', $issueTampered->errors()->toArray());
        $this->assertArrayHasKey('document_type', $issueTampered->errors()->toArray());
        $this->assertArrayHasKey('payment_status', $issueTampered->errors()->toArray());
        $this->assertArrayHasKey('sequence_key', $issueTampered->errors()->toArray());
        $this->assertArrayHasKey('sequence_period', $issueTampered->errors()->toArray());
    }
}


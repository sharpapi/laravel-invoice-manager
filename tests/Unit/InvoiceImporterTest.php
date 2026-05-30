<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use SharpAPI\InvoiceManager\Events\InvoiceImported;
use SharpAPI\InvoiceManager\Models\Invoice;
use SharpAPI\InvoiceManager\Models\InvoiceParty;
use SharpAPI\InvoiceManager\Services\InvoiceImporter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->importer = app(InvoiceImporter::class);
    $this->element = $this->fixture()[0];
});

it('stores one invoice with the correct child counts', function () {
    $invoice = $this->importer->store($this->element, ['sharp_api_job_id' => 'job-1']);

    expect(Invoice::count())->toBe(1)
        ->and($invoice->invoice_number)->toBe('INV-1688')
        ->and($invoice->currency)->toBe('MYR')
        ->and($invoice->lineItems)->toHaveCount(2)
        ->and($invoice->taxDetails)->toHaveCount(1)
        ->and($invoice->parties)->toHaveCount(2)
        ->and($invoice->seller)->not->toBeNull()
        ->and($invoice->buyer)->not->toBeNull()
        ->and($invoice->seller->bankDetails)->toHaveCount(1)
        ->and($invoice->buyer->bankDetails)->toHaveCount(0);
});

it('coerces empty strings to null', function () {
    $invoice = $this->importer->store($this->element);

    // invoice.notes / remarks / page_info are "" in the fixture.
    expect($invoice->notes)->toBeNull()
        ->and($invoice->remarks)->toBeNull()
        ->and($invoice->page_info)->toBeNull()
        // seller.trade_name is "" -> null
        ->and($invoice->seller->trade_name)->toBeNull()
        // financials.tax_details[0].tax_type is "" -> null
        ->and($invoice->taxDetails->first()->tax_type)->toBeNull();
});

it('casts dates to date columns and money to decimals', function () {
    $invoice = $this->importer->store($this->element);

    expect($invoice->issue_date)->toBeInstanceOf(Carbon::class)
        ->and($invoice->issue_date->toDateString())->toBe('2026-05-04')
        ->and($invoice->due_date->toDateString())->toBe('2026-06-07')
        ->and($invoice->document_date)->toBeNull()
        // decimal cast returns a numeric string with 2 places
        ->and((float) $invoice->total_payable)->toBe(373.0)
        ->and((float) $invoice->delivery_fee)->toBe(25.0);
});

it('maps seller and buyer addresses and bank details', function () {
    $invoice = $this->importer->store($this->element);

    $seller = $invoice->seller;
    expect($seller->role)->toBe(InvoiceParty::ROLE_SELLER)
        ->and($seller->name)->toBe('L Dairy Foods Sdn Bhd')
        ->and($seller->billing_city)->toBe('PETALING JAYA')
        ->and($seller->billing_country)->toBe('MY')
        ->and($seller->bankDetails->first()->bank_name)->toBe('UOB BANK')
        ->and($seller->contact_person)->toBeArray();

    $buyer = $invoice->buyer;
    expect($buyer->role)->toBe(InvoiceParty::ROLE_BUYER)
        ->and($buyer->billing_postcode)->toBe('55188')
        ->and($buyer->delivery_postcode)->toBe('55188')
        ->and($buyer->delivery_address_same_as_billing)->toBeTrue();
});

it('stores line item detail and the raw payload', function () {
    $invoice = $this->importer->store($this->element);

    $first = $invoice->lineItems->firstWhere('line_number', 1);
    expect($first->description)->toBe('Whole Peeled Tomatoes (2.5kg)')
        ->and((float) $first->quantity)->toBe(12.0)
        ->and((float) $first->unit_price)->toBe(29.0)
        ->and((float) $first->subtotal)->toBe(348.0)
        ->and((float) $first->weight)->toBe(2.5);

    expect($invoice->raw_payload)->toBeArray()
        ->and($invoice->terms_and_conditions)->toHaveCount(3)
        ->and($invoice->references)->toBeArray()
        ->and($invoice->source_pages)->toBe([1]);
});

it('does not duplicate when re-importing the same job id (update mode)', function () {
    config()->set('sharpapi-invoice-manager.import.on_duplicate', 'update');

    $first = $this->importer->store($this->element, ['sharp_api_job_id' => 'job-xyz']);
    $second = $this->importer->store($this->element, ['sharp_api_job_id' => 'job-xyz']);

    expect(Invoice::count())->toBe(1)
        ->and($second->id)->toBe($first->id)
        // children were replaced, not appended
        ->and($second->lineItems)->toHaveCount(2)
        ->and($second->parties)->toHaveCount(2)
        ->and($second->seller->bankDetails)->toHaveCount(1);
});

it('skips re-import when configured to skip', function () {
    config()->set('sharpapi-invoice-manager.import.on_duplicate', 'skip');

    $first = $this->importer->store($this->element, ['sharp_api_job_id' => 'job-skip']);
    $second = $this->importer->store($this->element, ['sharp_api_job_id' => 'job-skip']);

    expect(Invoice::count())->toBe(1)
        ->and($second->id)->toBe($first->id);
});

it('fires the InvoiceImported event', function () {
    Event::fake([InvoiceImported::class]);

    $this->importer->store($this->element);

    Event::assertDispatched(InvoiceImported::class);
});

it('stores many invoice elements from a result array', function () {
    $invoices = $this->importer->storeMany($this->fixture());

    expect($invoices)->toHaveCount(1)
        ->and(Invoice::count())->toBe(1);
});

it('accepts stdClass elements as returned by the live SDK', function () {
    // The SharpAPI SDK returns stdClass elements for some result shapes.
    $asObject = json_decode(json_encode($this->element));

    $invoice = $this->importer->store($asObject, ['sharp_api_job_id' => 'job-obj']);

    expect(Invoice::count())->toBe(1)
        ->and($invoice->invoice_number)->toBe('INV-1688')
        ->and($invoice->lineItems)->toHaveCount(2)
        ->and($invoice->seller->name)->toBe('L Dairy Foods Sdn Bhd')
        ->and($invoice->raw_payload)->toBeArray();
});

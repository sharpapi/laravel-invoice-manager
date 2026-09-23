<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use SharpAPI\InvoiceManager\Models\Invoice;
use SharpAPI\InvoiceManager\Models\InvoiceBankDetail;
use SharpAPI\InvoiceManager\Models\InvoiceLineItem;
use SharpAPI\InvoiceManager\Models\InvoiceParty;
use SharpAPI\InvoiceManager\Services\InvoiceImporter;

uses(RefreshDatabase::class);

class PurchaseInvoice extends Invoice {}

class Supplier extends InvoiceParty {}

class SupplierBankAccount extends InvoiceBankDetail {}

class PurchaseLine extends InvoiceLineItem {}

it('keeps the package foreign keys when models are swapped for differently named subclasses', function () {
    config()->set('sharpapi-invoice-manager.models', [
        'invoice' => PurchaseInvoice::class,
        'party' => Supplier::class,
        'bank_detail' => SupplierBankAccount::class,
        'line_item' => PurchaseLine::class,
    ]);

    $invoice = app(InvoiceImporter::class)->store($this->fixture()[0], ['sharp_api_job_id' => 'job-custom']);

    expect($invoice)->toBeInstanceOf(PurchaseInvoice::class)
        ->and($invoice->lineItems)->toHaveCount(2)
        ->and($invoice->lineItems->first())->toBeInstanceOf(PurchaseLine::class)
        ->and($invoice->lineItems->first()->invoice->is($invoice))->toBeTrue()
        ->and($invoice->parties)->toHaveCount(2)
        ->and($invoice->seller)->toBeInstanceOf(Supplier::class)
        ->and($invoice->seller->invoice->is($invoice))->toBeTrue()
        ->and($invoice->seller->bankDetails)->toHaveCount(1)
        ->and($invoice->seller->bankDetails->first()->party->is($invoice->seller))->toBeTrue();
});

<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use SharpAPI\Core\DTO\SharpApiJob;
use SharpAPI\InvoiceManager\Jobs\ParseAndStoreInvoiceJob;
use SharpAPI\InvoiceManager\Models\Invoice;
use SharpAPI\InvoiceManager\Models\InvoiceLineItem;
use SharpAPI\InvoiceManager\Services\InvoiceImporter;
use SharpAPI\InvoiceParser\InvoiceParserService;

uses(RefreshDatabase::class);

/**
 * Bind a fake parser that returns the committed fixture without any HTTP call.
 */
function bindFakeParser(array $resultList, string $status = 'success'): void
{
    $fake = new class($resultList, $status) extends InvoiceParserService
    {
        public function __construct(private array $resultList, private string $status)
        {
            // Intentionally skip the parent constructor: no API key / HTTP setup.
        }

        public function parseInvoice(string $filePath): string
        {
            return 'https://sharpapi.com/api/v1/job/status/fake-status';
        }

        public function fetchResults(string $statusUrl): SharpApiJob
        {
            return new SharpApiJob(
                id: 'fake-job-id',
                type: 'invoice_parse',
                status: $this->status,
                result: (object) $this->resultList,
            );
        }
    };

    app()->instance(InvoiceParserService::class, $fake);
}

beforeEach(function () {
    $this->tmpFile = tempnam(sys_get_temp_dir(), 'inv').'.pdf';
    file_put_contents($this->tmpFile, '%PDF-1.4 fake');
    bindFakeParser($this->fixture());
});

afterEach(function () {
    @unlink($this->tmpFile);
});

it('imports an invoice via the --sync command', function () {
    $this->artisan('invoice-manager:import', [
        'path' => $this->tmpFile,
        '--sync' => true,
    ])->assertSuccessful();

    expect(Invoice::count())->toBe(1);

    $invoice = Invoice::with(['lineItems', 'taxDetails', 'parties'])->first();

    expect($invoice->invoice_number)->toBe('INV-1688')
        ->and($invoice->sharp_api_job_id)->toBe('fake-job-id')
        ->and($invoice->source_file_name)->toBe(basename($this->tmpFile))
        ->and($invoice->lineItems)->toHaveCount(2)
        ->and($invoice->taxDetails)->toHaveCount(1)
        ->and($invoice->parties)->toHaveCount(2)
        ->and(InvoiceLineItem::count())->toBe(2)
        ->and((float) $invoice->total_payable)->toBe(373.0);
});

it('fails gracefully when the file does not exist', function () {
    $this->artisan('invoice-manager:import', [
        'path' => '/no/such/file.pdf',
        '--sync' => true,
    ])->assertFailed();

    expect(Invoice::count())->toBe(0);
});

it('dispatches a queued job by default (no --sync)', function () {
    Queue::fake();

    $this->artisan('invoice-manager:import', [
        'path' => $this->tmpFile,
    ])->assertSuccessful();

    Queue::assertPushed(ParseAndStoreInvoiceJob::class);
});

it('runs the queued job end to end', function () {
    $job = new ParseAndStoreInvoiceJob($this->tmpFile);
    $job->handle(app(InvoiceParserService::class), app(InvoiceImporter::class));

    expect(Invoice::count())->toBe(1)
        ->and(Invoice::first()->invoice_number)->toBe('INV-1688');
});

it('fails the queued job when SharpAPI reports a failed parse', function () {
    // The SDK returns a failed job without throwing; its result is an empty object.
    bindFakeParser([], 'failed');

    $job = new ParseAndStoreInvoiceJob($this->tmpFile);

    expect(fn () => $job->handle(app(InvoiceParserService::class), app(InvoiceImporter::class)))
        ->toThrow(RuntimeException::class, 'status: failed');

    expect(Invoice::count())->toBe(0);
});

it('fails the --sync command when SharpAPI reports a failed parse', function () {
    bindFakeParser([], 'failed');

    $this->artisan('invoice-manager:import', [
        'path' => $this->tmpFile,
        '--sync' => true,
    ])->assertFailed();

    expect(Invoice::count())->toBe(0);
});

it('still accepts the deprecated language argument without passing it on', function () {
    Queue::fake();

    $this->artisan('invoice-manager:import', [
        'path' => $this->tmpFile,
        '--language' => 'Polish',
    ])->assertSuccessful();

    Queue::assertPushed(ParseAndStoreInvoiceJob::class, fn (ParseAndStoreInvoiceJob $job) => $job->filePath === $this->tmpFile);

    $job = new ParseAndStoreInvoiceJob($this->tmpFile, 'Polish', ['source_file_name' => 'custom.pdf']);
    $job->handle(app(InvoiceParserService::class), app(InvoiceImporter::class));

    expect(Invoice::first()->source_file_name)->toBe('custom.pdf');
});

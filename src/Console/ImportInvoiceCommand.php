<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Console;

use Illuminate\Console\Command;
use SharpAPI\InvoiceManager\Jobs\ParseAndStoreInvoiceJob;
use SharpAPI\InvoiceManager\Services\InvoiceImporter;
use SharpAPI\InvoiceParser\InvoiceParserService;
use Throwable;

/**
 * @api
 */
class ImportInvoiceCommand extends Command
{
    protected $signature = 'invoice-manager:import
        {path : Path to the invoice file (PDF/TIFF/JPG/PNG)}
        {--language=English : Deprecated and ignored: the SharpAPI invoice parser takes no language hint}
        {--sync : Parse and store inline instead of dispatching a queued job}';

    protected $description = 'Parse an invoice file with SharpAPI and store every extracted field in the database';

    public function handle(): int
    {
        $path = (string) $this->argument('path');

        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $language = (string) $this->option('language');

        if (! $this->option('sync')) {
            ParseAndStoreInvoiceJob::dispatch($path, $language);
            $this->info("Dispatched parse-and-store job for: {$path}");

            return self::SUCCESS;
        }

        return $this->runSync($path);
    }

    protected function runSync(string $path): int
    {
        try {
            /** @var InvoiceParserService $parser */
            $parser = app(InvoiceParserService::class);
            /** @var InvoiceImporter $importer */
            $importer = app(InvoiceImporter::class);

            $this->info("Parsing {$path} ...");
            $statusUrl = $parser->parseInvoice($path);
            $job = $parser->fetchResults($statusUrl);

            // The SDK returns a failed job without throwing, so check the status.
            $result = $job->status === 'failed' ? null : $job->getResultArray();

            if ($result === null) {
                $this->error("SharpAPI returned no result (status: {$job->status}).");

                return self::FAILURE;
            }

            $invoices = $importer->storeMany($result, [
                'sharp_api_job_id' => $job->id,
                'source_file_path' => $path,
                'source_file_name' => basename($path),
            ]);

            $this->table(
                ['ID', 'Invoice #', 'Currency', 'Total'],
                $invoices->map(fn ($invoice) => [
                    $invoice->id,
                    $invoice->invoice_number ?? '-',
                    $invoice->currency ?? '-',
                    $invoice->total ?? '-',
                ])->all()
            );

            $this->info("Stored {$invoices->count()} invoice(s).");

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Import failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}

<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use RuntimeException;
use SharpAPI\InvoiceManager\Services\InvoiceImporter;
use SharpAPI\InvoiceParser\InvoiceParserService;

/**
 * Parses an invoice file via the SharpAPI Invoice Parser SDK, then persists the
 * structured result with the importer. Queue it for batch / async processing.
 *
 * @api
 */
class ParseAndStoreInvoiceJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    /**
     * @param  string  $filePath  Absolute path to the invoice file (PDF/TIFF/JPG/PNG).
     * @param  array  $meta  Extra metadata merged into the stored invoice.
     */
    public function __construct(
        public string $filePath,
        public ?string $language = null,
        public array $meta = [],
    ) {
        $this->onConnection(config('sharpapi-invoice-manager.queue.connection'));
        $this->onQueue(config('sharpapi-invoice-manager.queue.name'));
    }

    public function handle(InvoiceParserService $parser, InvoiceImporter $importer): void
    {
        $statusUrl = $parser->parseInvoice($this->filePath);
        $job = $parser->fetchResults($statusUrl);

        $result = $job->getResultArray();

        if ($result === null) {
            throw new RuntimeException(
                "SharpAPI returned no result for invoice file [{$this->filePath}] (status: {$job->status})."
            );
        }

        $meta = array_merge([
            'sharp_api_job_id' => $job->id,
            'source_file_path' => $this->filePath,
            'source_file_name' => basename($this->filePath),
        ], $this->meta);

        $importer->storeMany($result, $meta);
    }
}

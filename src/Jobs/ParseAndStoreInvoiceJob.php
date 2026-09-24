<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use SharpAPI\InvoiceManager\Services\InvoiceImporter;
use SharpAPI\InvoiceManager\Support\Config;
use SharpAPI\InvoiceParser\InvoiceParserService;
use Throwable;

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
     * Seconds the job may run. Set from queue.timeout, or the SharpAPI polling
     * wait plus a margin, because fetchResults() blocks while it polls.
     */
    public int $timeout;

    /**
     * Attempts allowed (queue.tries, default 1). A retry re-submits the invoice
     * to SharpAPI and uses quota again, so keep it low.
     */
    public int $tries;

    /**
     * Seconds to wait before a retry, when queue.tries allows one.
     */
    public int $backoff = 60;

    /**
     * Mark the job failed on timeout instead of releasing it for another try.
     */
    public bool $failOnTimeout = true;

    /**
     * @param  string  $filePath  Absolute path to a local invoice file (PDF/TIFF/JPG/PNG).
     * @param  string|null  $language  Deprecated and unused: the SharpAPI invoice parser takes no
     *                                 language hint. Still accepted so existing dispatch calls keep
     *                                 working; it will be removed in the next major version.
     * @param  array  $meta  Extra metadata merged into the stored invoice.
     */
    public function __construct(
        public string $filePath,
        public ?string $language = null,
        public array $meta = [],
    ) {
        $this->onConnection(config('sharpapi-invoice-manager.queue.connection'));
        $this->onQueue(config('sharpapi-invoice-manager.queue.name'));
        $this->timeout = Config::jobTimeout();
        $this->tries = Config::jobTries();
    }

    public function handle(InvoiceParserService $parser, InvoiceImporter $importer): void
    {
        $statusUrl = $parser->parseInvoice($this->filePath);
        $job = $parser->fetchResults($statusUrl);

        // The SDK returns a failed job without throwing, so check the status.
        $result = $job->status === 'failed' ? null : $job->getResultArray();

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

    /**
     * Log the final failure with the file it was importing.
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('SharpAPI invoice import failed.', [
            'file_path' => $this->filePath,
            'meta' => $this->meta,
            'exception' => $exception?->getMessage(),
        ]);
    }
}

---
name: sharpapi-invoice-manager
description: Install, configure, extend and test sharpapi/laravel-invoice-manager (ParseAndStoreInvoiceJob, invoice-manager:import, InvoiceImporter store/storeMany, InvoiceImported event, Invoice/InvoiceParty/InvoiceLineItem/InvoiceTaxDetail/InvoiceBankDetail models, Nova resources, config/sharpapi-invoice-manager.php). Use when importing invoice files into the database, queueing imports, listening for new invoices, swapping the models or Nova resources, or writing tests for invoice imports.
---

# SharpAPI Invoice Manager

## When to use this skill

- Installing `sharpapi/laravel-invoice-manager` or auditing an install.
- Importing invoice files (PDF/TIFF/JPG/PNG) from uploads, mailboxes or folders, synchronously or on a queue.
- Storing a parse result you already have (for example from a webhook).
- Reacting to new invoices, customizing the models, the table prefix or the Nova admin.
- Writing Pest tests for code that imports invoices.

Namespace: `SharpAPI\InvoiceManager\`. It builds on `sharpapi/laravel-invoice-parser` (`SharpAPI\InvoiceParser\InvoiceParserService`), which does the API call.

## Install / wiring checklist

1. `composer require sharpapi/laravel-invoice-manager`. Its provider (`InvoiceManagerServiceProvider`) and the parser's provider are auto-discovered.
2. `.env` (the API settings belong to the parser's config, `sharpapi-invoice-parser`):
   ```dotenv
   SHARP_API_KEY=your-api-key
   SHARP_API_JOB_STATUS_POLLING_WAIT=180        # optional, max seconds fetchResults() polls
   INVOICE_MANAGER_TABLE_PREFIX=invoice_         # optional, set BEFORE the first migrate
   INVOICE_MANAGER_ON_DUPLICATE=update           # update | skip | new
   INVOICE_MANAGER_QUEUE_CONNECTION=             # optional, null = app default
   INVOICE_MANAGER_QUEUE=                        # optional queue name
   INVOICE_MANAGER_QUEUE_TIMEOUT=                # optional job timeout, null = polling wait + 60
   INVOICE_MANAGER_QUEUE_TRIES=1                 # each retry re-submits the invoice (quota)
   INVOICE_MANAGER_NOVA=true                     # register Nova resources when Nova is installed
   ```
3. `php artisan migrate`. Migrations are loaded from the package; publishing them is optional (`--tag=sharpapi-invoice-manager-migrations`).
4. Optional: `php artisan vendor:publish --tag=sharpapi-invoice-manager-config`.
5. The job sets its own `$timeout`; make sure the worker / Horizon timeout and the connection's `retry_after` are at least that value (see Gotchas).

## API & config reference

| Class / command | Signature | Notes |
|---|---|---|
| `Jobs\ParseAndStoreInvoiceJob` | `__construct(string $filePath, ?string $language = null, array $meta = [])` | `ShouldQueue`. `handle(InvoiceParserService, InvoiceImporter)`: `parseInvoice()`, `fetchResults()`, then `storeMany()`. Throws `RuntimeException` on a `failed` parse. `$language` is deprecated and ignored. Connection and queue come from `queue.*` config. `$timeout` = `queue.timeout` or polling wait + 60 (240 by default), `$tries` = `queue.tries` (default 1), `$backoff` = 60, `$failOnTimeout` = true. `failed()` logs the file path and error. |
| `invoice-manager:import {path} {--sync} {--language=}` | Artisan | Without `--sync` it dispatches the job. With `--sync` it parses and stores inline, prints a table, and returns failure on any error. `--language` is deprecated and ignored. |
| `Services\InvoiceImporter::store(array\|object $result, array $meta = []): Invoice` | One invoice element | Accepts an array or `stdClass`. Runs in `DB::transaction`, applies `on_duplicate`, stores parties, bank details, line items and tax details, loads the relations, fires `InvoiceImported`. |
| `Services\InvoiceImporter::storeMany(array $resultArray, array $meta = []): Collection` | The whole `result` list | When there is more than one element, the job id becomes `"{jobId}-{index}"` per row. |
| `Events\InvoiceImported` | `public Invoice $invoice` | Dispatched inside the importer's transaction. Not fired when `skip` returns an existing invoice. |
| `Support\Config` | `table(string)`, `tablePrefix()`, `model(string $key, string $default)`, `onDuplicate()` | Resolve tables and model classes through this. |

`$meta` keys the importer reads: `sharp_api_job_id` (idempotency key), `source_file_path`, `source_file_name`.

Models (`SharpAPI\InvoiceManager\Models`), with default tables:

| Model | Table | Config key | Relations / helpers |
|---|---|---|---|
| `Invoice` | `invoice_invoices` | `models.invoice` | `lineItems()`, `taxDetails()`, `parties()`, `seller()`, `buyer()`, `total` accessor (`total_payable` ?? `total_incl_tax`) |
| `InvoiceParty` | `invoice_parties` | `models.party` | `invoice()`, `bankDetails()`, `sellers()` / `buyers()` scopes, `ROLE_SELLER` / `ROLE_BUYER` |
| `InvoiceBankDetail` | `invoice_bank_details` | `models.bank_detail` | `party()` |
| `InvoiceLineItem` | `invoice_line_items` | `models.line_item` | `invoice()` |
| `InvoiceTaxDetail` | `invoice_tax_details` | `models.tax_detail` | `invoice()` |

Unmapped groups land in JSON columns on `Invoice` (`references`, `e_invoice`, `sales_info`, `payment`, `logistics`, `terms_and_conditions`, `source_pages`) and the full element in `raw_payload`.

Config `config/sharpapi-invoice-manager.php`: `table_prefix`, `import.on_duplicate`, `queue.connection`, `queue.name`, `nova.enabled`, `nova.resource` (default `SharpAPI\InvoiceManager\Nova\Invoice`), `models.invoice|party|line_item|tax_detail|bank_detail`.

## Recipes

### Queue an uploaded invoice

```php
use Illuminate\Support\Facades\Storage;
use SharpAPI\InvoiceManager\Jobs\ParseAndStoreInvoiceJob;

$key = $request->file('invoice')->store('invoices', 'local');

ParseAndStoreInvoiceJob::dispatch(
    Storage::disk('local')->path($key),               // local path the worker can read
    null,                                              // $language: deprecated, ignored
    ['source_file_name' => $request->file('invoice')->getClientOriginalName()],
);
```

`$meta` is merged over the job's defaults (`sharp_api_job_id`, `source_file_path`, `source_file_name`), so a `sharp_api_job_id` there replaces the SharpAPI job id as the idempotency key. The package never deletes the file.

### Store a result you already have

```php
use SharpAPI\InvoiceManager\Services\InvoiceImporter;
use SharpAPI\InvoiceParser\InvoiceParserService;

$parser = app(InvoiceParserService::class);
$job = $parser->fetchResults($parser->parseInvoice($path)); // blocks while polling

if ($job->status === 'failed') {
    throw new RuntimeException("Invoice parse {$job->id} failed."); // fetchResults() does not throw
}

$invoices = app(InvoiceImporter::class)->storeMany(
    json_decode($job->getResultJson(), true),
    ['sharp_api_job_id' => $job->id, 'source_file_path' => $path, 'source_file_name' => basename($path)],
);
```

### Listen for imports

```php
use SharpAPI\InvoiceManager\Events\InvoiceImported;

Event::listen(function (InvoiceImported $event) {
    $event->invoice->seller?->name;
    $event->invoice->lineItems; // already loaded
});
```

The event fires inside the importer's transaction, before it commits. Give a queued listener `public $afterCommit = true;` so it never runs against uncommitted rows.

### Extend a model

```php
namespace App\Models;

class PurchaseInvoice extends \SharpAPI\InvoiceManager\Models\Invoice
{
    // your own relations, scopes, casts...
}
```

```php
// config/sharpapi-invoice-manager.php
'models' => [
    'invoice' => App\Models\PurchaseInvoice::class,
    // ...
],
```

Extend the package class (the importer and the event type-hint it). Any class name works: relationships use `invoice_id` / `invoice_party_id` explicitly. Add your own columns with a host migration on `Config::table('invoices')`.

### Customize the Nova admin

Subclass `SharpAPI\InvoiceManager\Nova\Invoice`, set `nova.resource` to it, and set `public static $model` to your model class if you swapped it: the package Nova resources point at the package models. The four sub-resources are always registered alongside it. Set `INVOICE_MANAGER_NOVA=false` to register nothing.

## Gotchas

- **`fetchResults()` blocks and polls** until the parse finishes, for up to `SHARP_API_JOB_STATUS_POLLING_WAIT` seconds (default 180), then throws `SharpAPI\Core\Exceptions\ApiException`. Never call it in a web request. The job sets its own `$timeout` (`queue.timeout`, default polling wait + 60 = 240s), but a worker or Horizon supervisor `timeout` below it still kills the job mid-poll, and a `retry_after` below it hands the job to a second worker. Keep the worker / Horizon timeout and the connection's `retry_after` at or above the job timeout, and raise `queue.timeout` if you raise the polling wait explicitly.
- **Keep `queue.tries` low.** Each attempt re-submits the file to SharpAPI and uses quota again. The default is 1; a timeout marks the job failed instead of retrying.
- **A failed parse does not throw in the SDK.** `fetchResults()` returns a `SharpApiJob` with `status === 'failed'`. The package job and `--sync` command check for it; your own code must too.
- **Local file paths only.** The parser reads the path with `file_get_contents()`. Storage disk keys, S3 paths and `UploadedFile` objects do not work, and the path must exist on the worker that runs the job.
- **Use `json_decode($job->getResultJson(), true)` for arrays.** `getResultArray()` casts only the top level; nested values can stay `stdClass`. The importer normalizes objects itself, but your own code reading the result should use the JSON route.
- **`on_duplicate` keys on `sharp_api_job_id`**, which has a unique index. `new` with a repeated job id throws a unique-constraint error; `update` replaces all child rows and generates a new `uuid`; `skip` returns the stored invoice without firing the event. Rows without a job id are always inserted.
- **`table_prefix` is read by the migrations and by the models.** Changing it after `migrate` points the models at tables that do not exist.
- The `--language` option and the job's `$language` argument do nothing. The parser has no language setting.

## Testing

The parser SDK sends requests through its own Guzzle client, so `Http::fake()` does not intercept it. Bind a fake `InvoiceParserService` instead, the way the package's own suite does:

```php
use SharpAPI\Core\DTO\SharpApiJob;
use SharpAPI\InvoiceParser\InvoiceParserService;

function fakeInvoiceParser(array $resultList, string $status = 'success'): void
{
    app()->instance(InvoiceParserService::class, new class($resultList, $status) extends InvoiceParserService
    {
        public function __construct(private array $resultList, private string $status) {} // skip API setup

        public function parseInvoice(string $filePath): string
        {
            return 'https://sharpapi.com/api/v1/job/status/fake';
        }

        public function fetchResults(string $statusUrl): SharpApiJob
        {
            return new SharpApiJob('fake-job-id', 'invoice_parse', $this->status, (object) $this->resultList);
        }
    });
}
```

- Feed it a list of invoice elements (a saved `getResultJson()` payload works), then run `(new ParseAndStoreInvoiceJob($path))->handle(app(InvoiceParserService::class), app(InvoiceImporter::class))` or `$this->artisan('invoice-manager:import', ['path' => $path, '--sync' => true])`.
- Cover the failure path with `fakeInvoiceParser([], 'failed')` and expect a `RuntimeException`.
- `Queue::fake()` + `Queue::assertPushed(ParseAndStoreInvoiceJob::class)` for dispatch; `Event::fake([InvoiceImported::class])` for listeners.
- Use `RefreshDatabase`; the package migrations load automatically.
- If anything resolves the real parser, set `config(['sharpapi-invoice-parser.api_key' => 'test-key'])`.

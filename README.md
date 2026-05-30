![SharpAPI GitHub cover](https://sharpapi.com/sharpapi-github-laravel-bg.jpg "SharpAPI Laravel Client")

# Invoice Manager for Laravel: AI Invoice Parsing, Database and Nova Admin (powered by SharpAPI)

## Turn any invoice (PDF, scan, or photo) into clean, queryable database rows and a ready-made admin UI, with one command.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sharpapi/laravel-invoice-manager.svg?style=flat-square)](https://packagist.org/packages/sharpapi/laravel-invoice-manager)
[![Total Downloads](https://img.shields.io/packagist/dt/sharpapi/laravel-invoice-manager.svg?style=flat-square)](https://packagist.org/packages/sharpapi/laravel-invoice-manager)

`laravel-invoice-manager` is the batteries-included layer on top of the [SharpAPI Invoice Parser](https://sharpapi.com/en/catalog/ai/accounting-finance/invoice-parser). The SharpAPI endpoint reads an invoice and returns 100+ structured fields. This package takes that result and does the part you would otherwise build by hand: a battle-tested database schema, Eloquent models, an idempotent importer, a queued job, an artisan command, and optional Laravel Nova resources.

You run one command. You get a fully populated `invoices` table with line items, tax details, seller and buyer parties, bank details, and the complete raw payload, all related and ready to query.

---

## Why this exists (the value)

Manual invoice processing costs businesses an average of **$15 to $40 per invoice** once you add up labor, errors, and delays. It is the single biggest source of accounts payable mistakes. The SharpAPI Invoice Parser takes that from **minutes per invoice to seconds** and removes manual data entry entirely.

But the parser hands you JSON. To actually *use* it you still need a schema, models, a mapper that handles missing fields and empty strings, idempotency so retries do not duplicate rows, and an admin screen so your team can see what came in. That is days to weeks of work, and it is the same work for every project.

This package is that work, done once, the right way:

- **Dream outcome:** every field from any invoice, in your own database, queryable with Eloquent, visible in a Nova admin, feeding your ERP or reconciliation pipeline.
- **Proven and reliable:** a normalized schema, an importer wrapped in a transaction, idempotent imports keyed on the SharpAPI job id, and a Pest test suite that runs with zero network calls.
- **Near-zero time delay:** `composer require`, `php artisan migrate`, then `php artisan invoice-manager:import invoice.pdf --sync`. Rows appear.
- **Near-zero effort:** no OCR to train, no parsing rules to maintain, no schema to design, no edge cases to chase. The AI does extraction, this package does persistence.

If you process invoices in Laravel, this is the shortest path from a file on disk to structured, managed data.

---

## Key Features

- **One-command import:** `invoice-manager:import {path}` parses with SharpAPI and stores everything.
- **Complete schema:** invoices, parties (seller and buyer), bank details, line items, and tax details, with frequently-queried values as real columns and rarely-queried groups as JSON.
- **Idempotent imports:** re-running the same SharpAPI job never creates duplicate rows (configurable: update, skip, or always new).
- **Queued processing:** dispatch `ParseAndStoreInvoiceJob` to handle invoices in the background and at scale.
- **Optional Laravel Nova admin:** ready-made resources that activate automatically when Nova is installed, and stay out of the way when it is not.
- **Clean data guarantees:** empty strings become `null`, dates become real `date` columns, money is `decimal(15,2)`.
- **Fully configurable and publishable:** table prefix, model classes, queue, and Nova behaviour are all config-driven.

---

## How it relates to `laravel-invoice-parser`

This package builds **on top of** [`sharpapi/laravel-invoice-parser`](https://github.com/sharpapi/laravel-invoice-parser), the thin SDK that calls the SharpAPI endpoint. It does not reimplement the API call; it depends on the parser and reuses its `InvoiceParserService`.

| Package | Responsibility |
|---------|----------------|
| `sharpapi/laravel-invoice-parser` | Calls the SharpAPI endpoint, returns the raw structured JSON. |
| `sharpapi/laravel-invoice-manager` | Stores that JSON in a managed database and gives you models, jobs, a command, and a Nova admin. |

Install the manager and the parser comes with it.

---

## Use Cases

- **Accounts payable automation:** vendor invoices land as structured rows, ready for approval and posting.
- **ERP and accounting sync:** feed parsed invoices into SAP, Oracle, NetSuite, QuickBooks, or Xero.
- **Spend analytics and vendor management:** query line items, totals, and tax across every supplier.
- **Audit and compliance:** keep the full raw payload alongside the normalized data for traceability.
- **Document digitization:** convert scanned and photographed invoices into clean database records.

---

## Requirements

- PHP >= 8.1
- Laravel >= 10.48.29
- A SharpAPI API key (free to start at [SharpAPI.com](https://sharpapi.com/))
- Laravel Nova (optional, only if you want the admin UI)

---

## Installation

1. Install the package via `composer`:

```bash
composer require sharpapi/laravel-invoice-manager
```

2. Register at [SharpAPI.com](https://sharpapi.com/) to obtain your API key.

3. Set the API key in your `.env` file (used by the underlying parser):

```bash
SHARP_API_KEY=your_api_key_here
```

4. Run the migrations (tables are created with the `invoice_` prefix by default):

```bash
php artisan migrate
```

5. **[OPTIONAL]** Publish the configuration file:

```bash
php artisan vendor:publish --tag=sharpapi-invoice-manager-config
```

6. **[OPTIONAL]** Publish the migrations to customize them before running:

```bash
php artisan vendor:publish --tag=sharpapi-invoice-manager-migrations
```

---

## Quickstart

### 1. Artisan command

Parse and store an invoice inline (hits SharpAPI with your key):

```bash
php artisan invoice-manager:import /path/to/invoice.pdf --sync
```

On success it prints a table of the stored invoices:

```
+----+-----------+----------+--------+
| ID | Invoice # | Currency | Total  |
+----+-----------+----------+--------+
| 1  | INV-1688  | MYR      | 373.00 |
+----+-----------+----------+--------+
```

Drop `--sync` to dispatch the work to a queue instead:

```bash
php artisan invoice-manager:import /path/to/invoice.pdf
```

### 2. Queued job

```php
use SharpAPI\InvoiceManager\Jobs\ParseAndStoreInvoiceJob;

ParseAndStoreInvoiceJob::dispatch('/path/to/invoice.pdf');
```

The job parses the file with SharpAPI, then persists every invoice in the result. Configure the queue connection and name in `config/sharpapi-invoice-manager.php`.

### 3. Service (full control)

If you already have a parse result (for example from a webhook), store it directly:

```php
use SharpAPI\InvoiceManager\Services\InvoiceImporter;
use SharpAPI\InvoiceParser\InvoiceParserService;

$parser = app(InvoiceParserService::class);
$importer = app(InvoiceImporter::class);

$statusUrl = $parser->parseInvoice('/path/to/invoice.pdf');
$job = $parser->fetchResults($statusUrl);

$invoices = $importer->storeMany($job->getResultArray(), [
    'sharp_api_job_id' => $job->id,
    'source_file_path' => '/path/to/invoice.pdf',
    'source_file_name' => 'invoice.pdf',
]);

$invoice = $invoices->first();
$invoice->invoice_number;            // "INV-1688"
$invoice->total;                     // total_payable, falling back to total_incl_tax
$invoice->lineItems;                 // collection of line items
$invoice->seller->name;              // "L Dairy Foods Sdn Bhd"
$invoice->buyer->billing_city;       // "Kuala Lumpur"
$invoice->taxDetails;                // collection of tax breakdowns
```

### Listen for imports

Every successful import fires an event:

```php
use SharpAPI\InvoiceManager\Events\InvoiceImported;

// In a listener
public function handle(InvoiceImported $event): void
{
    $invoice = $event->invoice;
    // notify, post to ERP, reconcile, etc.
}
```

---

## Database schema overview

All tables use the configurable `invoice_` prefix.

| Table | Holds |
|-------|-------|
| `invoices` | One row per detected invoice: document, invoice, and financial scalars as real columns; references, e-invoice, sales info, payment, logistics, and source pages as JSON; plus the full `raw_payload`. |
| `invoice_parties` | One seller and one buyer per invoice, with billing and delivery addresses flattened to columns. |
| `invoice_bank_details` | Bank accounts belonging to a party. |
| `invoice_line_items` | Every line item, with money and quantities as decimals and date fields as real dates. |
| `invoice_tax_details` | Tax breakdown rows (type, rate, taxable amount, tax amount). |

Money columns are `decimal(15,2)`, dates are real `date` columns, and empty strings from the API are coerced to `null`.

---

## Configuration

`config/sharpapi-invoice-manager.php`:

```php
return [
    'table_prefix' => env('INVOICE_MANAGER_TABLE_PREFIX', 'invoice_'),

    'import' => [
        // update | skip | new
        'on_duplicate' => env('INVOICE_MANAGER_ON_DUPLICATE', 'update'),
    ],

    'queue' => [
        'connection' => env('INVOICE_MANAGER_QUEUE_CONNECTION'),
        'name' => env('INVOICE_MANAGER_QUEUE'),
    ],

    'nova' => [
        'enabled' => env('INVOICE_MANAGER_NOVA', true),
        'resource' => \SharpAPI\InvoiceManager\Nova\Invoice::class,
    ],

    'models' => [
        'invoice' => \SharpAPI\InvoiceManager\Models\Invoice::class,
        'party' => \SharpAPI\InvoiceManager\Models\InvoiceParty::class,
        'line_item' => \SharpAPI\InvoiceManager\Models\InvoiceLineItem::class,
        'tax_detail' => \SharpAPI\InvoiceManager\Models\InvoiceTaxDetail::class,
        'bank_detail' => \SharpAPI\InvoiceManager\Models\InvoiceBankDetail::class,
    ],
];
```

Point any `models.*` entry at your own subclass to add behaviour without forking the package.

---

## Laravel Nova admin

If [Laravel Nova](https://nova.laravel.com/) is installed and `nova.enabled` is true, the package registers an **Invoice** resource automatically, with the line items, tax details, and parties exposed as related resources, and the raw JSON groups shown as read-only code fields. No manual registration required.

If Nova is not installed, nothing happens and the rest of the package works exactly the same.

> Nova admin screenshot placeholder. Add a screenshot of the Invoice detail view here.

---

## Testing

```bash
composer test
```

The suite runs fully offline against a committed fixture using Orchestra Testbench and in-memory SQLite. No API key and no network access are required.

---

## Suggested GitHub topics

`laravel-invoice-manager`, `invoice-management`, `laravel-invoice`, `ai-invoice-parser`, `accounts-payable`, `laravel-nova`, `nova-resource`, `invoice-database`, `invoice-ocr`, `sharpapi`

---

## Support & Feedback

For issues or suggestions, please:

- [Open an issue on GitHub](https://github.com/sharpapi/laravel-invoice-manager/issues)
- Join our [Telegram community](https://t.me/sharpapi_community)

---

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for a detailed list of changes.

---

## Credits

- [A2Z WEB LTD](https://github.com/a2zwebltd)
- [Dawid Makowski](https://github.com/makowskid)
- Enhance your [Laravel AI](https://sharpapi.com/) capabilities!

---

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

---

## Follow Us

Stay updated with news, tutorials, and case studies:

- [SharpAPI on X (Twitter)](https://x.com/SharpAPI)
- [SharpAPI on YouTube](https://www.youtube.com/@SharpAPI)
- [SharpAPI on Vimeo](https://vimeo.com/SharpAPI)
- [SharpAPI on LinkedIn](https://www.linkedin.com/products/a2z-web-ltd-sharpapicom-automate-with-aipowered-api/)
- [SharpAPI on Facebook](https://www.facebook.com/profile.php?id=61554115896974)

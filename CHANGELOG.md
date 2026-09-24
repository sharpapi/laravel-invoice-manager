# Changelog

All notable changes to `sharpapi/laravel-invoice-manager` will be documented in this file.

## v1.2.1 - 2026-09-24

- `ParseAndStoreInvoiceJob` now sets its own `$timeout`, so a worker's default 60 second timeout no longer kills it while `fetchResults()` polls SharpAPI. It comes from the new `queue.timeout` config (`INVOICE_MANAGER_QUEUE_TIMEOUT`) and defaults to the parser's `api_job_status_polling_wait` plus 60 seconds (240 by default). The worker / Horizon timeout and the connection's `retry_after` must still be at least this value.
- The job now sets `$tries` from the new `queue.tries` config (`INVOICE_MANAGER_QUEUE_TRIES`, default 1), because every retry re-submits the invoice to SharpAPI and uses quota. It also sets `$backoff = 60` and `$failOnTimeout = true`.
- The job logs its final failure (file path, meta and error) through a new `failed()` method.

## v1.2.0 - 2026-09-23

- `ParseAndStoreInvoiceJob` and `invoice-manager:import --sync` now fail when SharpAPI reports the parse as `failed`. Before, the SDK returned the failed job without throwing and the job finished "successfully" with nothing stored.
- Deprecated the unused `$language` argument of `ParseAndStoreInvoiceJob` and the `--language` option of `invoice-manager:import`. The SharpAPI invoice parser takes no language hint, so the value was never sent. Both are still accepted and will be removed in the next major version.
- Ships Laravel Boost resources: a core guideline (`resources/boost/guidelines/core.blade.php`) and the `sharpapi-invoice-manager` skill.
- Model relationships now name their foreign keys (`invoice_id`, `invoice_party_id`) explicitly, so `models.*` subclasses with a different class name (for example `App\Models\PurchaseInvoice`) no longer break imports and relations.

## v1.1.0 - 2026-05-30

- Raised the minimum PHP requirement to `^8.2`. PHP 8.1 is no longer supported because the test tooling (Pest / paratest) requires PHP 8.2+.
- Expanded the CI matrix to test against Laravel 12 (testbench 10) and PHP 8.4, and dropped the unsupported PHP 8.1 jobs.

## v1.0.0 - 2026-05-30

- Initial release.
- Database migrations for invoices, parties, bank details, line items and tax details (configurable `invoice_` table prefix).
- Eloquent models with relationships, casts and scopes.
- `InvoiceImporter` service: idempotent, transactional mapping of SharpAPI result JSON to the database.
- `ParseAndStoreInvoiceJob` queued job and `invoice-manager:import` artisan command.
- Optional Laravel Nova resources, auto-registered only when Nova is installed.
- Pest + Orchestra Testbench test suite running fully offline.

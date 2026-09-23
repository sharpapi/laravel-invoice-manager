## SharpAPI Invoice Manager (sharpapi/laravel-invoice-manager)

Parses invoice files with SharpAPI and stores every field in `invoice_*` tables, with optional Nova resources.

@verbatim
- Import only through `SharpAPI\InvoiceManager\Jobs\ParseAndStoreInvoiceJob` (or `invoice-manager:import`) or `SharpAPI\InvoiceManager\Services\InvoiceImporter::store()` / `storeMany()`. Never create `Invoice` rows or children by hand: that skips the mapping, the transaction and the event.
- Resolve model classes from `sharpapi-invoice-manager.models.*` (`Support\Config::model()`), never hard-code them. Custom models must extend the package models.
- Tables get the `table_prefix` (default `invoice_`, so `invoice_invoices`), read at migration time. Set it before the first `migrate`.
- `import.on_duplicate` (`update`|`skip`|`new`) keys on `sharp_api_job_id`, which is unique: `new` with a repeated job id throws a unique-constraint error.
- React to imports with the `SharpAPI\InvoiceManager\Events\InvoiceImported` event (`$event->invoice`). Nova resources register only when `nova.enabled` is true and Laravel Nova is installed.
@endverbatim

For integration details, use the `sharpapi-invoice-manager` skill.

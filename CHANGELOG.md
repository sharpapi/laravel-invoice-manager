# Changelog

All notable changes to `sharpapi/laravel-invoice-manager` will be documented in this file.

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

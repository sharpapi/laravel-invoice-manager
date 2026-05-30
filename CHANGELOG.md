# Changelog

All notable changes to `sharpapi/laravel-invoice-manager` will be documented in this file.

## v1.0.0 - 2026-05-30

- Initial release.
- Database migrations for invoices, parties, bank details, line items and tax details (configurable `invoice_` table prefix).
- Eloquent models with relationships, casts and scopes.
- `InvoiceImporter` service: idempotent, transactional mapping of SharpAPI result JSON to the database.
- `ParseAndStoreInvoiceJob` queued job and `invoice-manager:import` artisan command.
- Optional Laravel Nova resources, auto-registered only when Nova is installed.
- Pest + Orchestra Testbench test suite running fully offline.

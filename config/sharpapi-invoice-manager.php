<?php

declare(strict_types=1);

use SharpAPI\InvoiceManager\Models\Invoice;
use SharpAPI\InvoiceManager\Models\InvoiceBankDetail;
use SharpAPI\InvoiceManager\Models\InvoiceLineItem;
use SharpAPI\InvoiceManager\Models\InvoiceParty;
use SharpAPI\InvoiceManager\Models\InvoiceTaxDetail;

return [

    /*
    |--------------------------------------------------------------------------
    | Table prefix
    |--------------------------------------------------------------------------
    |
    | Every table created by this package is prefixed with this value to avoid
    | collisions with the host application's own tables. Change it before the
    | first migration run if "invoice_" clashes with existing tables.
    |
    */
    'table_prefix' => env('INVOICE_MANAGER_TABLE_PREFIX', 'invoice_'),

    /*
    |--------------------------------------------------------------------------
    | Import behaviour
    |--------------------------------------------------------------------------
    |
    | How the importer reacts when an invoice with the same SharpAPI job id has
    | already been stored:
    |   update -> update the existing invoice and replace its child rows
    |   skip   -> leave the existing invoice untouched and return it
    |   new    -> always insert a brand new invoice row
    |
    */
    'import' => [
        'on_duplicate' => env('INVOICE_MANAGER_ON_DUPLICATE', 'update'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Queue
    |--------------------------------------------------------------------------
    |
    | Connection and queue name used by ParseAndStoreInvoiceJob. Leave null to
    | use the application defaults.
    |
    */
    'queue' => [
        'connection' => env('INVOICE_MANAGER_QUEUE_CONNECTION'),
        'name' => env('INVOICE_MANAGER_QUEUE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Laravel Nova
    |--------------------------------------------------------------------------
    |
    | The Nova resources are only registered when Laravel Nova is installed AND
    | this flag is enabled. Point "resource" at your own subclass to customise
    | the admin UI without forking the package.
    |
    */
    'nova' => [
        'enabled' => env('INVOICE_MANAGER_NOVA', true),
        'resource' => SharpAPI\InvoiceManager\Nova\Invoice::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    |
    | Override any of these with your own Eloquent classes (typically extending
    | the package models) to add behaviour without touching the package.
    |
    */
    'models' => [
        'invoice' => Invoice::class,
        'party' => InvoiceParty::class,
        'line_item' => InvoiceLineItem::class,
        'tax_detail' => InvoiceTaxDetail::class,
        'bank_detail' => InvoiceBankDetail::class,
    ],

];

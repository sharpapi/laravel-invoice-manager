<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use SharpAPI\InvoiceManager\Models\Invoice;

/**
 * Fired after an invoice (and its children) has been persisted by the importer.
 *
 * @api
 */
class InvoiceImported
{
    use Dispatchable;
    use SerializesModels;

    public function __construct(public Invoice $invoice) {}
}

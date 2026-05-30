<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SharpAPI\InvoiceManager\Support\Config;

/**
 * @api
 */
class InvoiceBankDetail extends Model
{
    protected $guarded = [];

    public function getTable(): string
    {
        return Config::table('bank_details');
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Config::model('party', InvoiceParty::class), 'invoice_party_id');
    }
}

<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SharpAPI\InvoiceManager\Support\Config;

/**
 * @api
 */
class InvoiceTaxDetail extends Model
{
    protected $guarded = [];

    protected $casts = [
        'tax_rate' => 'decimal:4',
        'taxable_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
    ];

    public function getTable(): string
    {
        return Config::table('tax_details');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Config::model('invoice', Invoice::class), 'invoice_id');
    }
}

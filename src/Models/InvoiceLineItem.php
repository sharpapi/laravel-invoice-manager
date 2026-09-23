<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use SharpAPI\InvoiceManager\Support\Config;

/**
 * @api
 */
class InvoiceLineItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'quantity' => 'decimal:4',
        'free_quantity' => 'decimal:4',
        'total_units' => 'decimal:4',
        'weight' => 'decimal:4',
        'unit_price' => 'decimal:4',
        'discount_percent' => 'decimal:4',
        'discount_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'tax_amount' => 'decimal:2',
        'total_excl_tax' => 'decimal:2',
        'total_incl_tax' => 'decimal:2',
        'expiry_date' => 'date',
        'service_start_date' => 'date',
        'service_end_date' => 'date',
    ];

    public function getTable(): string
    {
        return Config::table('line_items');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Config::model('invoice', Invoice::class), 'invoice_id');
    }
}

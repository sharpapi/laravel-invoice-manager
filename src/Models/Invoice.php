<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use SharpAPI\InvoiceManager\Support\Config;

/**
 * @property string|null $invoice_number
 * @property string|null $currency
 * @property float|null $total_payable
 * @property float|null $total_incl_tax
 *
 * @api
 */
class Invoice extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_invoice' => 'boolean',
        'is_copy' => 'boolean',
        'issue_date' => 'date',
        'due_date' => 'date',
        'document_date' => 'date',
        'order_date' => 'date',
        'delivery_date' => 'date',
        'shipping_date' => 'date',
        'pricing_date' => 'date',
        'exchange_rate' => 'decimal:6',
        'late_payment_interest_rate' => 'decimal:4',
        'subtotal' => 'decimal:2',
        'gross_amount' => 'decimal:2',
        'total_discount_amount' => 'decimal:2',
        'shipping_charge' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'total_excl_tax' => 'decimal:2',
        'total_tax_amount' => 'decimal:2',
        'service_tax_amount' => 'decimal:2',
        'total_incl_tax' => 'decimal:2',
        'rounding_adjustment' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'amount_due' => 'decimal:2',
        'terms_and_conditions' => 'array',
        'references' => 'array',
        'e_invoice' => 'array',
        'sales_info' => 'array',
        'payment' => 'array',
        'logistics' => 'array',
        'source_pages' => 'array',
        'raw_payload' => 'array',
    ];

    public function getTable(): string
    {
        return Config::table('invoices');
    }

    public function lineItems(): HasMany
    {
        return $this->hasMany(Config::model('line_item', InvoiceLineItem::class), 'invoice_id');
    }

    public function taxDetails(): HasMany
    {
        return $this->hasMany(Config::model('tax_detail', InvoiceTaxDetail::class), 'invoice_id');
    }

    public function parties(): HasMany
    {
        return $this->hasMany(Config::model('party', InvoiceParty::class), 'invoice_id');
    }

    public function seller(): HasOne
    {
        return $this->hasOne(Config::model('party', InvoiceParty::class), 'invoice_id')
            ->where('role', InvoiceParty::ROLE_SELLER);
    }

    public function buyer(): HasOne
    {
        return $this->hasOne(Config::model('party', InvoiceParty::class), 'invoice_id')
            ->where('role', InvoiceParty::ROLE_BUYER);
    }

    /**
     * Best-effort grand total: prefer total_payable, fall back to total_incl_tax.
     */
    protected function total(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->total_payable ?? $this->total_incl_tax);
    }
}

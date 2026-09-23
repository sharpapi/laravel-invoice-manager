<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use SharpAPI\InvoiceManager\Support\Config;

/**
 * @property string $role
 *
 * @api
 */
class InvoiceParty extends Model
{
    public const ROLE_SELLER = 'seller';

    public const ROLE_BUYER = 'buyer';

    protected $guarded = [];

    protected $casts = [
        'delivery_address_same_as_billing' => 'boolean',
        'contact_person' => 'array',
        'attention_to' => 'array',
    ];

    public function getTable(): string
    {
        return Config::table('parties');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Config::model('invoice', Invoice::class), 'invoice_id');
    }

    public function bankDetails(): HasMany
    {
        return $this->hasMany(Config::model('bank_detail', InvoiceBankDetail::class), 'invoice_party_id');
    }

    public function scopeSellers(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_SELLER);
    }

    public function scopeBuyers(Builder $query): Builder
    {
        return $query->where('role', self::ROLE_BUYER);
    }
}

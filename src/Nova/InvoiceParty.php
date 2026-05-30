<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Nova;

use Illuminate\Database\Eloquent\Model;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

/**
 * HasMany sub-resource for invoice parties (seller / buyer). Hidden from the
 * main navigation.
 *
 * @api
 */
class InvoiceParty extends Resource
{
    /**
     * @var class-string<Model>
     */
    public static $model = \SharpAPI\InvoiceManager\Models\InvoiceParty::class;

    public static $title = 'name';

    /**
     * @var array<int, string>
     */
    public static $search = ['name', 'vat_id', 'registration_number'];

    public static $displayInNavigation = false;

    /**
     * @return array<int, Field>
     */
    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),
            Text::make('Role', 'role')->sortable(),
            Text::make('Name', 'name'),
            Text::make('VAT ID', 'vat_id')->hideFromIndex(),
            Text::make('Registration #', 'registration_number')->hideFromIndex(),
            Text::make('City', 'billing_city')->hideFromIndex(),
            Text::make('Country', 'billing_country')->hideFromIndex(),
            Text::make('Email', 'email')->hideFromIndex(),
            Text::make('Phone', 'phone')->hideFromIndex(),
            Boolean::make('Delivery = Billing', 'delivery_address_same_as_billing')->hideFromIndex(),
            Code::make('Contact Person', 'contact_person')->json()->onlyOnDetail(),
            Code::make('Attention To', 'attention_to')->json()->onlyOnDetail(),

            HasMany::make('Bank Details', 'bankDetails', InvoiceBankDetail::class),
        ];
    }

    public static function uriKey(): string
    {
        return 'sharpapi-invoice-parties';
    }
}

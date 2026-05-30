<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Nova;

use Illuminate\Database\Eloquent\Model;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

/**
 * HasMany sub-resource for invoice line items. Hidden from the main navigation.
 *
 * @api
 */
class InvoiceLineItem extends Resource
{
    /**
     * @var class-string<Model>
     */
    public static $model = \SharpAPI\InvoiceManager\Models\InvoiceLineItem::class;

    public static $title = 'description';

    /**
     * @var array<int, string>
     */
    public static $search = ['description', 'item_code', 'barcode'];

    public static $displayInNavigation = false;

    /**
     * @return array<int, Field>
     */
    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),
            Number::make('Line', 'line_number')->sortable(),
            Text::make('Description', 'description'),
            Number::make('Qty', 'quantity'),
            Text::make('UoM', 'unit_of_measure')->hideFromIndex(),
            Number::make('Unit Price', 'unit_price'),
            Number::make('Subtotal', 'subtotal'),
            Number::make('Tax', 'tax_amount')->hideFromIndex(),
            Number::make('Total excl. Tax', 'total_excl_tax')->hideFromIndex(),
            Number::make('Total incl. Tax', 'total_incl_tax'),
            Text::make('Item Code', 'item_code')->hideFromIndex(),
            Text::make('Barcode', 'barcode')->hideFromIndex(),
            Date::make('Expiry Date', 'expiry_date')->hideFromIndex(),
        ];
    }

    public static function uriKey(): string
    {
        return 'sharpapi-invoice-line-items';
    }
}

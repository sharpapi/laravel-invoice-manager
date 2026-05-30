<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Nova;

use Illuminate\Database\Eloquent\Model;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

/**
 * HasMany sub-resource for invoice tax details. Hidden from the main navigation.
 *
 * @api
 */
class InvoiceTaxDetail extends Resource
{
    /**
     * @var class-string<Model>
     */
    public static $model = \SharpAPI\InvoiceManager\Models\InvoiceTaxDetail::class;

    public static $title = 'tax_type';

    public static $displayInNavigation = false;

    /**
     * @return array<int, Field>
     */
    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),
            Text::make('Tax Type', 'tax_type'),
            Number::make('Rate', 'tax_rate'),
            Number::make('Taxable Amount', 'taxable_amount'),
            Number::make('Tax Amount', 'tax_amount'),
        ];
    }

    public static function uriKey(): string
    {
        return 'sharpapi-invoice-tax-details';
    }
}

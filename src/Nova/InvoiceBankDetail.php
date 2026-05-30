<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Nova;

use Illuminate\Database\Eloquent\Model;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

/**
 * HasMany sub-resource for party bank details. Hidden from the main navigation.
 *
 * @api
 */
class InvoiceBankDetail extends Resource
{
    /**
     * @var class-string<Model>
     */
    public static $model = \SharpAPI\InvoiceManager\Models\InvoiceBankDetail::class;

    public static $title = 'bank_name';

    public static $displayInNavigation = false;

    /**
     * @return array<int, Field>
     */
    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),
            Text::make('Bank', 'bank_name'),
            Text::make('Account Name', 'account_name'),
            Text::make('Account Number', 'account_number'),
            Text::make('SWIFT', 'swift_code')->hideFromIndex(),
            Text::make('IBAN', 'iban')->hideFromIndex(),
        ];
    }

    public static function uriKey(): string
    {
        return 'sharpapi-invoice-bank-details';
    }
}

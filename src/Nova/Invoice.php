<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Nova;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\Date;
use Laravel\Nova\Fields\Field;
use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Panel;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

/**
 * Nova resource for managed invoices. Only ever loaded when laravel/nova is
 * installed and the package's nova.enabled flag is true.
 *
 * @api
 */
class Invoice extends Resource
{
    /**
     * @var class-string<Model>
     */
    public static $model = \SharpAPI\InvoiceManager\Models\Invoice::class;

    public static $title = 'invoice_number';

    /**
     * @var array<int, string>
     */
    public static $search = ['id', 'uuid', 'invoice_number'];

    public static $group = 'Invoices';

    /**
     * @return array<int, Field|\Laravel\Nova\Panel>
     */
    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),

            Text::make('Invoice #', 'invoice_number')->sortable(),

            Text::make('Seller', fn () => $this->seller?->name)->onlyOnIndex(),
            Text::make('Buyer', fn () => $this->buyer?->name)->onlyOnIndex(),

            Text::make('Currency', 'currency')->sortable(),
            Number::make('Total', 'total_payable')->sortable(),
            Date::make('Issue Date', 'issue_date')->sortable(),
            Date::make('Due Date', 'due_date')->hideFromIndex(),

            new Panel('Document', $this->documentFields()),
            new Panel('Invoice', $this->invoiceFields()),
            new Panel('Financials', $this->financialFields()),
            new Panel('Raw Groups', $this->jsonFields()),

            HasMany::make('Line Items', 'lineItems', InvoiceLineItem::class),
            HasMany::make('Tax Details', 'taxDetails', InvoiceTaxDetail::class),
            HasMany::make('Parties', 'parties', InvoiceParty::class),
        ];
    }

    /**
     * @return array<int, Field>
     */
    protected function documentFields(): array
    {
        return [
            Text::make('UUID', 'uuid')->onlyOnDetail(),
            Text::make('SharpAPI Job ID', 'sharp_api_job_id')->onlyOnDetail(),
            Text::make('Source File', 'source_file_name')->hideFromIndex(),
            Text::make('Document Type', 'document_type')->hideFromIndex(),
            Text::make('Original Label', 'original_type_label')->hideFromIndex(),
            Boolean::make('Is Invoice', 'is_invoice')->hideFromIndex(),
            Boolean::make('Is Copy', 'is_copy')->hideFromIndex(),
        ];
    }

    /**
     * @return array<int, Field>
     */
    protected function invoiceFields(): array
    {
        return [
            Text::make('Page Info', 'page_info')->onlyOnDetail(),
            Textarea::make('Notes', 'notes')->onlyOnDetail(),
            Textarea::make('Remarks', 'remarks')->onlyOnDetail(),
            Code::make('Terms & Conditions', 'terms_and_conditions')->json()->onlyOnDetail(),
        ];
    }

    /**
     * @return array<int, Field>
     */
    protected function financialFields(): array
    {
        return [
            Number::make('Subtotal', 'subtotal')->onlyOnDetail(),
            Number::make('Total excl. Tax', 'total_excl_tax')->onlyOnDetail(),
            Number::make('Total Tax', 'total_tax_amount')->onlyOnDetail(),
            Number::make('Total incl. Tax', 'total_incl_tax')->onlyOnDetail(),
            Number::make('Total Payable', 'total_payable')->onlyOnDetail(),
            Number::make('Amount Paid', 'amount_paid')->onlyOnDetail(),
            Number::make('Amount Due', 'amount_due')->onlyOnDetail(),
        ];
    }

    /**
     * @return array<int, Field>
     */
    protected function jsonFields(): array
    {
        return [
            Code::make('References', 'references')->json()->onlyOnDetail(),
            Code::make('E-Invoice', 'e_invoice')->json()->onlyOnDetail(),
            Code::make('Payment', 'payment')->json()->onlyOnDetail(),
            Code::make('Logistics', 'logistics')->json()->onlyOnDetail(),
            Code::make('Sales Info', 'sales_info')->json()->onlyOnDetail(),
            Code::make('Raw Payload', 'raw_payload')->json()->onlyOnDetail(),
        ];
    }

    public static function uriKey(): string
    {
        return 'sharpapi-invoices';
    }

    public function authorizedToDelete(Request $request): bool
    {
        return true;
    }
}

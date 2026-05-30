<?php

declare(strict_types=1);

namespace SharpAPI\InvoiceManager\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SharpAPI\InvoiceManager\Events\InvoiceImported;
use SharpAPI\InvoiceManager\Models\Invoice;
use SharpAPI\InvoiceManager\Models\InvoiceParty;
use SharpAPI\InvoiceManager\Support\Arr;
use SharpAPI\InvoiceManager\Support\Config;

/**
 * Maps a single SharpAPI invoice result element onto the managed invoice
 * schema, idempotently and inside a transaction.
 *
 * @api
 */
class InvoiceImporter
{
    /**
     * Store one invoice element (the object found inside the API `result[]`).
     *
     * Accepts either an associative array or a stdClass: the SharpAPI SDK
     * returns array elements for some result shapes and objects for others.
     *
     * @param  array|object  $result  One invoice element from the SharpAPI result.
     * @param  array  $meta  Optional: sharp_api_job_id, source_file_path, source_file_name.
     */
    public function store(array|object $result, array $meta = []): Invoice
    {
        $result = $this->normalize($result);

        return DB::transaction(function () use ($result, $meta): Invoice {
            $invoiceClass = Config::model('invoice', Invoice::class);

            $jobId = $meta['sharp_api_job_id'] ?? null;
            $existing = $jobId
                ? $invoiceClass::query()->where('sharp_api_job_id', $jobId)->first()
                : null;

            if ($existing && Config::onDuplicate() === 'skip') {
                return $existing->load($this->relations());
            }

            $attributes = $this->mapInvoiceAttributes($result, $meta);

            if ($existing && Config::onDuplicate() === 'update') {
                $existing->update($attributes);
                $invoice = $existing;
                $this->clearChildren($invoice);
            } else {
                /** @var Invoice $invoice */
                $invoice = $invoiceClass::query()->create($attributes);
            }

            $this->storeParties($invoice, $result);
            $this->storeLineItems($invoice, $result);
            $this->storeTaxDetails($invoice, $result);

            $invoice = $invoice->load($this->relations());

            InvoiceImported::dispatch($invoice);

            return $invoice;
        });
    }

    /**
     * Store many invoice elements (the whole API `result` array).
     *
     * A single SharpAPI job may return more than one invoice. The job id is
     * unique per row, so when there are multiple elements each one gets a
     * deterministic suffix ("{jobId}-{index}") to keep idempotency intact
     * without violating the unique constraint.
     *
     * @param  array  $resultArray  List of invoice elements.
     */
    public function storeMany(array $resultArray, array $meta = []): Collection
    {
        $elements = array_values($resultArray);
        $multiple = count($elements) > 1;
        $baseJobId = $meta['sharp_api_job_id'] ?? null;

        return collect($elements)->map(function (array|object $element, int $index) use ($meta, $multiple, $baseJobId): Invoice {
            if ($baseJobId !== null && $multiple) {
                $meta['sharp_api_job_id'] = "{$baseJobId}-{$index}";
            }

            return $this->store($element, $meta);
        });
    }

    /**
     * Normalize an element to a deep associative array. Handles stdClass
     * elements (and nested objects) returned by the SharpAPI SDK.
     */
    protected function normalize(array|object $result): array
    {
        if (is_array($result)) {
            return $result;
        }

        /** @var array $decoded */
        $decoded = json_decode(json_encode($result) ?: '[]', true);

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array<int, string>
     */
    protected function relations(): array
    {
        return ['lineItems', 'taxDetails', 'parties.bankDetails', 'seller.bankDetails', 'buyer.bankDetails'];
    }

    protected function mapInvoiceAttributes(array $result, array $meta): array
    {
        return [
            'uuid' => (string) Str::uuid(),
            'sharp_api_job_id' => $meta['sharp_api_job_id'] ?? null,
            'source_file_path' => $meta['source_file_path'] ?? null,
            'source_file_name' => $meta['source_file_name'] ?? null,

            // document
            'document_type' => Arr::string($result, 'document.type'),
            'original_type_label' => Arr::string($result, 'document.original_type_label'),
            'is_invoice' => Arr::bool($result, 'document.is_invoice'),
            'is_copy' => Arr::bool($result, 'document.is_copy'),
            'copy_type' => Arr::string($result, 'document.copy_type'),

            // invoice group
            'invoice_number' => Arr::string($result, 'invoice.invoice_number'),
            'issue_date' => Arr::date($result, 'invoice.issue_date'),
            'due_date' => Arr::date($result, 'invoice.due_date'),
            'document_date' => Arr::date($result, 'invoice.document_date'),
            'order_date' => Arr::date($result, 'invoice.order_date'),
            'delivery_date' => Arr::date($result, 'invoice.delivery_date'),
            'shipping_date' => Arr::date($result, 'invoice.shipping_date'),
            'pricing_date' => Arr::date($result, 'invoice.pricing_date'),
            'currency' => Arr::string($result, 'invoice.currency'),
            'exchange_rate' => Arr::number($result, 'invoice.exchange_rate'),
            'page_info' => Arr::string($result, 'invoice.page_info'),
            'amount_in_words' => Arr::string($result, 'invoice.amount_in_words'),
            'notes' => Arr::string($result, 'invoice.notes'),
            'remarks' => Arr::string($result, 'invoice.remarks'),
            'delivery_instructions' => Arr::string($result, 'invoice.delivery_instructions'),
            'late_payment_interest_rate' => Arr::number($result, 'invoice.late_payment_interest_rate'),
            'terms_and_conditions' => Arr::arrayOrNull($result, 'invoice.terms_and_conditions'),

            // financials scalars
            'subtotal' => Arr::number($result, 'financials.subtotal'),
            'gross_amount' => Arr::number($result, 'financials.gross_amount'),
            'total_discount_amount' => Arr::number($result, 'financials.total_discount_amount'),
            'shipping_charge' => Arr::number($result, 'financials.shipping_charge'),
            'delivery_fee' => Arr::number($result, 'financials.delivery_fee'),
            'total_excl_tax' => Arr::number($result, 'financials.total_excl_tax'),
            'total_tax_amount' => Arr::number($result, 'financials.total_tax_amount'),
            'service_tax_amount' => Arr::number($result, 'financials.service_tax_amount'),
            'total_incl_tax' => Arr::number($result, 'financials.total_incl_tax'),
            'rounding_adjustment' => Arr::number($result, 'financials.rounding_adjustment'),
            'total_payable' => Arr::number($result, 'financials.total_payable'),
            'amount_paid' => Arr::number($result, 'financials.amount_paid'),
            'amount_due' => Arr::number($result, 'financials.amount_due'),

            // JSON blobs
            'references' => Arr::arrayOrNull($result, 'references'),
            'e_invoice' => Arr::arrayOrNull($result, 'e_invoice'),
            'sales_info' => Arr::arrayOrNull($result, 'sales_info'),
            'payment' => Arr::arrayOrNull($result, 'payment'),
            'logistics' => Arr::arrayOrNull($result, 'logistics'),
            'source_pages' => Arr::arrayOrNull($result, 'source_pages'),

            'raw_payload' => $result,
        ];
    }

    protected function storeParties(Invoice $invoice, array $result): void
    {
        $seller = Arr::get($result, 'seller');
        if (is_array($seller)) {
            $this->storeParty($invoice, $seller, InvoiceParty::ROLE_SELLER, 'address');
        }

        $buyer = Arr::get($result, 'buyer');
        if (is_array($buyer)) {
            $this->storeParty($invoice, $buyer, InvoiceParty::ROLE_BUYER, 'billing_address');
        }
    }

    /**
     * @param  string  $billingKey  Which sub-key holds the billing address
     *                              (seller uses "address", buyer uses "billing_address").
     */
    protected function storeParty(Invoice $invoice, array $data, string $role, string $billingKey): void
    {
        $attributes = [
            'role' => $role,
            'name' => Arr::string($data, 'name'),
            'trade_name' => Arr::string($data, 'trade_name'),
            'registration_number' => Arr::string($data, 'registration_number'),
            'tin' => Arr::string($data, 'tin'),
            'brn' => Arr::string($data, 'brn'),
            'sst_id' => Arr::string($data, 'sst_id'),
            'gst_id' => Arr::string($data, 'gst_id'),
            'vat_id' => Arr::string($data, 'vat_id'),
            'msic_code' => Arr::string($data, 'msic_code'),
            'business_activity' => Arr::string($data, 'business_activity'),
            'customer_account_number' => Arr::string($data, 'customer_account_number'),

            'phone' => Arr::string($data, 'phone'),
            'fax' => Arr::string($data, 'fax'),
            'email' => Arr::string($data, 'email'),
            'website' => Arr::string($data, 'website'),
            'contact_person' => Arr::arrayOrNull($data, 'contact_person'),
            'attention_to' => Arr::arrayOrNull($data, 'attention_to'),

            'delivery_address_same_as_billing' => Arr::bool($data, 'delivery_address_same_as_billing'),
        ];

        $attributes += $this->mapAddress($data, $billingKey, 'billing_');
        $attributes += $this->mapAddress($data, 'delivery_address', 'delivery_');

        /** @var InvoiceParty $party */
        $party = $invoice->parties()->create($attributes);

        $banks = Arr::get($data, 'bank_details');
        if (is_array($banks)) {
            foreach ($banks as $bank) {
                if (! is_array($bank)) {
                    continue;
                }
                $party->bankDetails()->create([
                    'bank_name' => Arr::string($bank, 'bank_name'),
                    'account_name' => Arr::string($bank, 'account_name'),
                    'account_number' => Arr::string($bank, 'account_number'),
                    'sort_code' => Arr::string($bank, 'sort_code'),
                    'swift_code' => Arr::string($bank, 'swift_code'),
                    'iban' => Arr::string($bank, 'iban'),
                ]);
            }
        }
    }

    /**
     * Flatten an address sub-object onto prefixed party columns.
     *
     * @return array<string, string|null>
     */
    protected function mapAddress(array $data, string $key, string $prefix): array
    {
        return [
            $prefix.'location_name' => Arr::string($data, "$key.location_name"),
            $prefix.'recipient_name' => Arr::string($data, "$key.recipient_name"),
            $prefix.'street_line_1' => Arr::string($data, "$key.street_line_1"),
            $prefix.'street_line_2' => Arr::string($data, "$key.street_line_2"),
            $prefix.'city' => Arr::string($data, "$key.city"),
            $prefix.'state' => Arr::string($data, "$key.state"),
            $prefix.'postcode' => Arr::string($data, "$key.postcode"),
            $prefix.'country' => Arr::string($data, "$key.country"),
        ];
    }

    protected function storeLineItems(Invoice $invoice, array $result): void
    {
        $items = Arr::get($result, 'line_items');
        if (! is_array($items)) {
            return;
        }

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $invoice->lineItems()->create([
                'line_number' => Arr::number($item, 'line_number'),
                'item_code' => Arr::string($item, 'item_code'),
                'stock_code' => Arr::string($item, 'stock_code'),
                'barcode' => Arr::string($item, 'barcode'),
                'description' => Arr::string($item, 'description'),
                'classification_code' => Arr::string($item, 'classification_code'),
                'country_of_origin' => Arr::string($item, 'country_of_origin'),
                'quantity' => Arr::number($item, 'quantity'),
                'free_quantity' => Arr::number($item, 'free_quantity'),
                'unit_of_measure' => Arr::string($item, 'unit_of_measure'),
                'unit_of_measure_raw' => Arr::string($item, 'unit_of_measure_raw'),
                'pack_size' => Arr::string($item, 'pack_size'),
                'total_units' => Arr::number($item, 'total_units'),
                'weight' => Arr::number($item, 'weight'),
                'weight_uom' => Arr::string($item, 'weight_uom'),
                'unit_price' => Arr::number($item, 'unit_price'),
                'discount_percent' => Arr::number($item, 'discount_percent'),
                'discount_amount' => Arr::number($item, 'discount_amount'),
                'subtotal' => Arr::number($item, 'subtotal'),
                'tax_rate' => Arr::number($item, 'tax_rate'),
                'tax_type' => Arr::string($item, 'tax_type'),
                'tax_amount' => Arr::number($item, 'tax_amount'),
                'total_excl_tax' => Arr::number($item, 'total_excl_tax'),
                'total_incl_tax' => Arr::number($item, 'total_incl_tax'),
                'expiry_date' => Arr::date($item, 'expiry_date'),
                'batch_lot_number' => Arr::string($item, 'batch_lot_number'),
                'service_start_date' => Arr::date($item, 'service_start_date'),
                'service_end_date' => Arr::date($item, 'service_end_date'),
            ]);
        }
    }

    protected function storeTaxDetails(Invoice $invoice, array $result): void
    {
        $taxes = Arr::get($result, 'financials.tax_details');
        if (! is_array($taxes)) {
            return;
        }

        foreach ($taxes as $tax) {
            if (! is_array($tax)) {
                continue;
            }
            $invoice->taxDetails()->create([
                'tax_type' => Arr::string($tax, 'tax_type'),
                'tax_rate' => Arr::number($tax, 'tax_rate'),
                'taxable_amount' => Arr::number($tax, 'taxable_amount'),
                'tax_amount' => Arr::number($tax, 'tax_amount'),
            ]);
        }
    }

    /**
     * Remove existing child rows before re-importing in "update" mode.
     */
    protected function clearChildren(Invoice $invoice): void
    {
        $invoice->lineItems()->delete();
        $invoice->taxDetails()->delete();

        // Delete bank details explicitly (do not rely on DB cascade, which is
        // off by default on sqlite), then remove the parties themselves.
        foreach ($invoice->parties()->get() as $party) {
            $party->bankDetails()->delete();
            $party->delete();
        }
    }
}

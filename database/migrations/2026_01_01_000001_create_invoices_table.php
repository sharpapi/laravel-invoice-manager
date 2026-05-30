<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use SharpAPI\InvoiceManager\Support\Config;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(Config::table('invoices'), function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->index();

            // SharpAPI job id used for idempotent imports.
            $table->string('sharp_api_job_id')->nullable()->unique();

            // Source file metadata.
            $table->string('source_file_path')->nullable();
            $table->string('source_file_name')->nullable();

            // document group
            $table->string('document_type')->nullable();
            $table->string('original_type_label')->nullable();
            $table->boolean('is_invoice')->nullable();
            $table->boolean('is_copy')->nullable();
            $table->string('copy_type')->nullable();

            // invoice group scalars
            $table->string('invoice_number')->nullable()->index();
            $table->date('issue_date')->nullable()->index();
            $table->date('due_date')->nullable();
            $table->date('document_date')->nullable();
            $table->date('order_date')->nullable();
            $table->date('delivery_date')->nullable();
            $table->date('shipping_date')->nullable();
            $table->date('pricing_date')->nullable();
            $table->string('currency', 3)->nullable();
            $table->decimal('exchange_rate', 15, 6)->nullable();
            $table->string('page_info')->nullable();
            $table->text('amount_in_words')->nullable();
            $table->text('notes')->nullable();
            $table->text('remarks')->nullable();
            $table->text('delivery_instructions')->nullable();
            $table->decimal('late_payment_interest_rate', 8, 4)->nullable();
            $table->json('terms_and_conditions')->nullable();

            // financials scalars
            $table->decimal('subtotal', 15, 2)->nullable();
            $table->decimal('gross_amount', 15, 2)->nullable();
            $table->decimal('total_discount_amount', 15, 2)->nullable();
            $table->decimal('shipping_charge', 15, 2)->nullable();
            $table->decimal('delivery_fee', 15, 2)->nullable();
            $table->decimal('total_excl_tax', 15, 2)->nullable();
            $table->decimal('total_tax_amount', 15, 2)->nullable();
            $table->decimal('service_tax_amount', 15, 2)->nullable();
            $table->decimal('total_incl_tax', 15, 2)->nullable();
            $table->decimal('rounding_adjustment', 15, 2)->nullable();
            $table->decimal('total_payable', 15, 2)->nullable();
            $table->decimal('amount_paid', 15, 2)->nullable();
            $table->decimal('amount_due', 15, 2)->nullable();

            // low-query nested groups stored as JSON
            $table->json('references')->nullable();
            $table->json('e_invoice')->nullable();
            $table->json('sales_info')->nullable();
            $table->json('payment')->nullable();
            $table->json('logistics')->nullable();
            $table->json('source_pages')->nullable();

            // lossless original element
            $table->json('raw_payload')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Config::table('invoices'));
    }
};

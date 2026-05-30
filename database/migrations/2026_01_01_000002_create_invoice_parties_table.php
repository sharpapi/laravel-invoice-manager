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
        Schema::create(Config::table('parties'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                ->constrained(Config::table('invoices'))
                ->cascadeOnDelete();
            $table->string('role'); // seller|buyer

            // identity
            $table->string('name')->nullable();
            $table->string('trade_name')->nullable();
            $table->string('registration_number')->nullable();
            $table->string('tin')->nullable();
            $table->string('brn')->nullable();
            $table->string('sst_id')->nullable();
            $table->string('gst_id')->nullable();
            $table->string('vat_id')->nullable();
            $table->string('msic_code')->nullable();
            $table->string('business_activity')->nullable();
            $table->string('customer_account_number')->nullable();

            // billing address
            $table->string('billing_location_name')->nullable();
            $table->string('billing_recipient_name')->nullable();
            $table->string('billing_street_line_1')->nullable();
            $table->string('billing_street_line_2')->nullable();
            $table->string('billing_city')->nullable();
            $table->string('billing_state')->nullable();
            $table->string('billing_postcode')->nullable();
            $table->string('billing_country')->nullable();

            // delivery address
            $table->string('delivery_recipient_name')->nullable();
            $table->string('delivery_location_name')->nullable();
            $table->string('delivery_street_line_1')->nullable();
            $table->string('delivery_street_line_2')->nullable();
            $table->string('delivery_city')->nullable();
            $table->string('delivery_state')->nullable();
            $table->string('delivery_postcode')->nullable();
            $table->string('delivery_country')->nullable();
            $table->boolean('delivery_address_same_as_billing')->nullable();

            // contact
            $table->string('phone')->nullable();
            $table->string('fax')->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->json('contact_person')->nullable();
            $table->json('attention_to')->nullable();

            $table->timestamps();

            $table->index(['invoice_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Config::table('parties'));
    }
};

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
        Schema::create(Config::table('line_items'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                ->constrained(Config::table('invoices'))
                ->cascadeOnDelete();

            $table->integer('line_number')->nullable()->index();
            $table->string('item_code')->nullable();
            $table->string('stock_code')->nullable();
            $table->string('barcode')->nullable();
            $table->text('description')->nullable();
            $table->string('classification_code')->nullable();
            $table->string('country_of_origin')->nullable();

            $table->decimal('quantity', 15, 4)->nullable();
            $table->decimal('free_quantity', 15, 4)->nullable();
            $table->string('unit_of_measure')->nullable();
            $table->string('unit_of_measure_raw')->nullable();
            $table->string('pack_size')->nullable();
            $table->decimal('total_units', 15, 4)->nullable();
            $table->decimal('weight', 15, 4)->nullable();
            $table->string('weight_uom')->nullable();

            $table->decimal('unit_price', 15, 4)->nullable();
            $table->decimal('discount_percent', 8, 4)->nullable();
            $table->decimal('discount_amount', 15, 2)->nullable();
            $table->decimal('subtotal', 15, 2)->nullable();
            $table->decimal('tax_rate', 8, 4)->nullable();
            $table->string('tax_type')->nullable();
            $table->decimal('tax_amount', 15, 2)->nullable();
            $table->decimal('total_excl_tax', 15, 2)->nullable();
            $table->decimal('total_incl_tax', 15, 2)->nullable();

            $table->date('expiry_date')->nullable();
            $table->string('batch_lot_number')->nullable();
            $table->date('service_start_date')->nullable();
            $table->date('service_end_date')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Config::table('line_items'));
    }
};

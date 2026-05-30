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
        Schema::create(Config::table('tax_details'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')
                ->constrained(Config::table('invoices'))
                ->cascadeOnDelete();
            $table->string('tax_type')->nullable();
            $table->decimal('tax_rate', 8, 4)->nullable();
            $table->decimal('taxable_amount', 15, 2)->nullable();
            $table->decimal('tax_amount', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Config::table('tax_details'));
    }
};

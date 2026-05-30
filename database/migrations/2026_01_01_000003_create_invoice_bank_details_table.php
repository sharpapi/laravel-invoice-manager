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
        Schema::create(Config::table('bank_details'), function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_party_id')
                ->constrained(Config::table('parties'))
                ->cascadeOnDelete();
            $table->string('bank_name')->nullable();
            $table->string('account_name')->nullable();
            $table->string('account_number')->nullable();
            $table->string('sort_code')->nullable();
            $table->string('swift_code')->nullable();
            $table->string('iban')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(Config::table('bank_details'));
    }
};

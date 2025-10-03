<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique(); // ISO 4217 currency code (USD, EUR, etc.)
            $table->string('name'); // English name
            $table->string('name_ar'); // Arabic name
            $table->string('symbol', 10); // Currency symbol ($, €, £, etc.)
            $table->string('symbol_ar', 10)->nullable(); // Arabic currency symbol
            $table->string('position', 10)->default('before'); // before or after (for symbol positioning)
            $table->integer('decimal_places')->default(2); // Number of decimal places
            $table->string('decimal_separator', 1)->default('.'); // Decimal separator
            $table->string('thousands_separator', 1)->default(','); // Thousands separator
            $table->boolean('is_active')->default(true); // Whether currency is active
            $table->boolean('is_default')->default(false); // Whether this is the default currency
            $table->boolean('is_base')->default(false); // Whether this is the base currency for exchange rates
            $table->integer('sort_order')->default(0); // Display order
            $table->timestamps();

            // Indexes
            $table->index(['is_active', 'sort_order']);
            $table->index(['is_default']);
            $table->index(['is_base']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};

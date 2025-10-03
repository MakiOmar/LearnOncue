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
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_currency_id')->constrained('currencies')->onDelete('cascade');
            $table->foreignId('to_currency_id')->constrained('currencies')->onDelete('cascade');
            $table->decimal('rate', 15, 8); // Exchange rate with high precision
            $table->string('source', 50)->default('manual'); // Source: manual, api, etc.
            $table->string('api_provider', 50)->nullable(); // API provider name if from API
            $table->timestamp('last_updated')->nullable(); // When rate was last updated
            $table->timestamp('expires_at')->nullable(); // When rate expires (for API rates)
            $table->boolean('is_active')->default(true); // Whether rate is active
            $table->timestamps();

            // Ensure unique combination of from_currency and to_currency
            $table->unique(['from_currency_id', 'to_currency_id']);
            
            // Indexes
            $table->index(['from_currency_id', 'to_currency_id', 'is_active']);
            $table->index(['last_updated']);
            $table->index(['expires_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};

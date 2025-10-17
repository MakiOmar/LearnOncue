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
        Schema::create('currency_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('multi_currency_enabled')->default(false); // Whether multi-currency is enabled
            $table->foreignId('default_currency_id')->nullable()->constrained('currencies')->onDelete('set null');
            $table->string('exchange_rate_source', 50)->default('manual'); // manual, api, etc.
            $table->string('api_provider', 50)->nullable(); // API provider for exchange rates
            $table->string('api_key', 255)->nullable(); // API key for exchange rate service
            $table->integer('update_interval_hours')->default(24); // How often to update rates (in hours)
            $table->timestamp('last_api_update')->nullable(); // Last time rates were updated via API
            $table->boolean('auto_update_enabled')->default(false); // Whether to auto-update rates
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currency_settings');
    }
};

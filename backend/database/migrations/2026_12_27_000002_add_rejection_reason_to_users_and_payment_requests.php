<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'payment_requests'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('rejection_reason', 500)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['users', 'payment_requests'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('rejection_reason');
            });
        }
    }
};

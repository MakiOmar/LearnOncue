<?php

use App\Models\Menu;
use Database\Seeders\HomepageChromeSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (Menu::query()->exists()) {
            return;
        }

        (new HomepageChromeSeeder)->run();
    }

    public function down(): void
    {
        // Seeded chrome data is owned by step 1; do not drop on rollback.
    }
};
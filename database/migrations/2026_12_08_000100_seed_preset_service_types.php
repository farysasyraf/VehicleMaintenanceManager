<?php

use Database\Seeders\ServiceTypeSeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Make sure the built-in service types exist. The phone app runs migrations
 * on start-up but never seeders, so the presets are installed here.
 * The seeder uses updateOrCreate, so running it again is harmless.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new ServiceTypeSeeder)->run();
    }

    public function down(): void
    {
        // Presets are left in place; user data may refer to them.
    }
};

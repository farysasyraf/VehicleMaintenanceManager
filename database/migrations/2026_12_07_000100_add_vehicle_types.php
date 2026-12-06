<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicles', function (Blueprint $table) {
            $table->string('type')->default('car')->after('user_id'); // car, motorcycle, scooter
            $table->unsignedSmallInteger('engine_cc')->nullable()->after('fuel_type');
        });

        Schema::table('service_types', function (Blueprint $table) {
            // null = every vehicle type; otherwise comma list, e.g. "motorcycle,scooter"
            $table->string('applies_to')->nullable()->after('category');
            // Two-wheeler intervals for shared items (e.g. engine oil is due sooner on a bike).
            $table->unsignedInteger('moto_interval_km')->nullable()->after('default_interval_months');
            $table->unsignedSmallInteger('moto_interval_months')->nullable()->after('moto_interval_km');
        });
    }

    public function down(): void
    {
        Schema::table('vehicles', fn (Blueprint $t) => $t->dropColumn(['type', 'engine_cc']));
        Schema::table('service_types', fn (Blueprint $t) => $t->dropColumn(['applies_to', 'moto_interval_km', 'moto_interval_months']));
    }
};

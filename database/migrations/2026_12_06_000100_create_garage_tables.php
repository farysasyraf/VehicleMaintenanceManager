<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nickname')->nullable();
            $table->string('make');
            $table->string('model');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('plate_number')->nullable();
            $table->string('vin')->nullable();
            $table->string('colour')->nullable();
            $table->string('fuel_type')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedInteger('odometer')->default(0);
            $table->timestamp('odometer_updated_at')->nullable();
            $table->date('purchase_date')->nullable();
            $table->decimal('purchase_price', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        // Presets have user_id = null; custom types belong to a user.
        Schema::create('service_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('category')->default('maintenance'); // maintenance, repair, tyres, inspection, other
            $table->unsignedInteger('default_interval_km')->nullable();
            $table->unsignedSmallInteger('default_interval_months')->nullable();
            $table->string('icon')->nullable();
            $table->timestamps();
        });

        Schema::create('service_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('performed_on');
            $table->unsignedInteger('odometer')->nullable();
            $table->string('title');
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('workshop')->nullable();
            $table->string('parts')->nullable(); // e.g. "5W-30 fully synthetic, Bosch F026407006"
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'performed_on']);
        });

        Schema::create('service_record_service_type', function (Blueprint $table) {
            $table->foreignId('service_record_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_type_id')->constrained()->cascadeOnDelete();
            $table->primary(['service_record_id', 'service_type_id']);
        });

        Schema::create('maintenance_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('interval_km')->nullable();
            $table->unsignedSmallInteger('interval_months')->nullable();
            $table->unsignedInteger('last_done_km')->nullable();
            $table->date('last_done_on')->nullable();
            $table->unsignedInteger('due_soon_km')->default(1000);
            $table->unsignedSmallInteger('due_soon_days')->default(30);
            $table->boolean('active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['vehicle_id', 'service_type_id']);
        });

        Schema::create('odometer_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('reading');
            $table->date('recorded_on');
            $table->string('source')->default('manual'); // manual, service, fuel
            $table->timestamps();
            $table->index(['vehicle_id', 'recorded_on']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->morphs('attachable');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->date('filled_on');
            $table->unsignedInteger('odometer');
            $table->decimal('litres', 8, 2);
            $table->decimal('price_per_litre', 8, 3);
            $table->decimal('total_cost', 10, 2);
            $table->boolean('full_tank')->default(true);
            $table->string('station')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'odometer']);
        });

        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // road_tax, insurance, licence, inspection, warranty, other
            $table->string('title')->nullable();
            $table->string('provider')->nullable();
            $table->string('reference_number')->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->unsignedSmallInteger('remind_days_before')->default(30);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vehicle_documents');
        Schema::dropIfExists('fuel_logs');
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('odometer_readings');
        Schema::dropIfExists('maintenance_schedules');
        Schema::dropIfExists('service_record_service_type');
        Schema::dropIfExists('service_records');
        Schema::dropIfExists('service_types');
        Schema::dropIfExists('vehicles');
    }
};

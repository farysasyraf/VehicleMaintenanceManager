<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('phone_notifications')->default(false);
            $table->string('notify_time', 5)->default('09:00'); // HH:MM, app timezone
            $table->boolean('notify_services')->default(true);
            $table->boolean('notify_documents')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_notifications', 'notify_time', 'notify_services', 'notify_documents']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('name', 191);
            $table->string('device_uid', 191)->unique();
            $table->string('device_type', 40);
            $table->string('connection_method', 40);
            $table->string('agent_driver', 40)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->unsignedSmallInteger('port')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('sync_authorized')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['connection_method', 'is_enabled']);
        });

        Schema::create('device_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_device_id')->constrained('attendance_devices')->cascadeOnDelete();
            $table->string('event_type', 40);
            $table->string('status', 20);
            $table->text('message')->nullable();
            $table->unsignedInteger('records_received')->default(0);
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index(['attendance_device_id', 'occurred_at']);
            $table->index(['status', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('device_sync_logs');
        Schema::dropIfExists('attendance_devices');
    }
};

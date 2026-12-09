<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biometric_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('name');
            $table->string('cloud_id', 100)->unique();
            $table->string('serial_number', 100)->nullable()->index();
            $table->string('device_id_number', 50)->nullable();
            $table->string('model_name', 100)->nullable();
            $table->string('firmware_version', 100)->nullable();
            $table->string('mac_address', 50)->nullable();
            $table->string('ip_address', 60)->nullable();
            $table->string('location', 255)->nullable();
            $table->string('protocol', 30)->default('websocket');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_online')->default(false);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('last_punch_at')->nullable();
            $table->unsignedInteger('total_users_on_device')->nullable();
            $table->unsignedInteger('total_logs_on_device')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('biometric_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->foreignId('biometric_device_id')->nullable()->constrained('biometric_devices')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cloud_id', 100)->nullable()->index();
            $table->string('enroll_id', 100)->index();
            $table->timestamp('punch_time');
            $table->string('verify_mode', 40)->nullable();
            $table->string('in_out_mode', 30)->nullable();
            $table->string('status', 40)->default('processed'); // processed, unmatched_user, unregistered_device, ignored_duplicate
            $table->string('message', 500)->nullable();
            $table->longText('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'punch_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_logs');
        Schema::dropIfExists('biometric_devices');
    }
};

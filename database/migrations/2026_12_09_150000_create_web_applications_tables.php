<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('app_url')->nullable();
            $table->string('webhook_url')->nullable();
            $table->string('http_method', 10)->default('POST');
            $table->string('api_key', 255)->unique();
            $table->string('api_secret', 255)->nullable();
            $table->string('auth_type', 30)->default('bearer'); // bearer, x_api_key, body_token, basic
            $table->string('auth_header_name', 100)->default('X-API-KEY');
            $table->json('custom_headers')->nullable();
            $table->unsignedInteger('timeout_seconds')->default(15);
            $table->boolean('sync_on_create')->default(true);
            $table->boolean('sync_on_update')->default(true);
            $table->boolean('sync_on_delete')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_status', 20)->nullable();
            $table->text('last_sync_error')->nullable();
            $table->timestamps();
        });

        Schema::create('company_web_application', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('web_application_id')->constrained('web_applications')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'web_application_id'], 'company_web_app_unique');
        });

        Schema::create('web_application_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('web_application_id')->constrained('web_applications')->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('event', 60);
            $table->string('endpoint_url')->nullable();
            $table->string('http_method', 10)->default('POST');
            $table->longText('request_payload')->nullable();
            $table->integer('response_status')->nullable();
            $table->longText('response_body')->nullable();
            $table->string('status', 20)->default('failed'); // success, failed
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['web_application_id', 'created_at']);
            $table->index(['company_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_application_sync_logs');
        Schema::dropIfExists('company_web_application');
        Schema::dropIfExists('web_applications');
    }
};

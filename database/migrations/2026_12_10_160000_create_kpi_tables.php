<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Company-wide KPI rules: attendance targets, final weights, grades, min work days.
        Schema::create('kpi_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('rules');
            $table->timestamps();
        });

        // Role-based performance templates (Telesales, HR hiring, Courier, ...).
        Schema::create('kpi_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('name');
            $table->string('input_mode')->default('daily_report'); // daily_report | manager_rating
            $table->json('fields');   // daily report / rating inputs
            $table->json('metrics');  // scoring rules (target, points, formula)
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'key']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('kpi_template_id')->nullable()->after('department')->constrained('kpi_templates')->nullOnDelete();
        });

        // One work report per employee per day.
        Schema::create('kpi_daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kpi_template_id')->constrained('kpi_templates')->cascadeOnDelete();
            $table->date('date');
            $table->json('data');
            $table->timestamps();

            $table->unique(['user_id', 'date']);
        });

        // Monthly manager review: ratings (for manager-assessed roles), note, on-leave flag.
        Schema::create('kpi_monthly_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('month', 7); // Y-m
            $table->json('ratings')->nullable();
            $table->text('note')->nullable();
            $table->boolean('on_leave')->default(false);
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kpi_monthly_reviews');
        Schema::dropIfExists('kpi_daily_reports');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kpi_template_id');
        });
        Schema::dropIfExists('kpi_templates');
        Schema::dropIfExists('kpi_settings');
    }
};

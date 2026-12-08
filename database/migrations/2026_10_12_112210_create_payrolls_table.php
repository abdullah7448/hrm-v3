<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('company_id')->nullable();
            $table->string('month_year'); // E.g., 2026-10, 2026-09

            // Attendance Quantities
            $table->integer('day_count')->default(30);
            $table->integer('active_days')->default(0);
            $table->integer('late_days')->default(0);
            $table->integer('leave_days')->default(0);
            $table->integer('leave_days_hold')->default(0);
            $table->integer('absent_days')->default(0);

            // Training & Internship Config
            $table->integer('training_days')->default(0);
            $table->integer('internship_days')->default(0);
            $table->decimal('internship_percent', 5, 2)->default(80);

            // Earnings
            $table->decimal('basic_salary', 10, 2)->default(0);
            $table->decimal('received_basic_salary', 10, 2)->default(0);
            $table->decimal('attendance_bonus', 10, 2)->default(0);
            $table->decimal('overtime', 10, 2)->default(0);
            $table->decimal('eid_bonus', 10, 2)->default(0);
            $table->decimal('baby_care_bonus', 10, 2)->default(0);
            $table->decimal('upsale_payment', 10, 2)->default(0);
            $table->decimal('training_payment', 10, 2)->default(0);
            $table->decimal('internship_payment', 10, 2)->default(0);

            // Deductions & Fines
            $table->decimal('pre_payment', 10, 2)->default(0);
            $table->decimal('absent_fine', 10, 2)->default(0);
            $table->decimal('normal_fine', 10, 2)->default(0);
            $table->decimal('advance_salary', 10, 2)->default(0);

            // Variable Logs (Multiple entries in a month)
            $table->json('upsale_logs')->nullable();
            $table->json('fine_logs')->nullable();
            $table->json('advance_logs')->nullable();

            // Payment Info & Final Total
            $table->string('payment_address')->default('Cash');
            $table->decimal('net_salary', 10, 2)->default(0);

            $table->timestamps();

            $table->unique(['user_id', 'month_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_to')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();

            $table->string('title');
            $table->text('description')->nullable();
            $table->string('priority')->default('medium');   // low, medium, high
            $table->string('source')->default('assigned');   // assigned (by admin) | self (by employee)
            $table->date('due_date')->nullable();

            // pending -> in_progress -> submitted -> reviewed
            $table->string('status')->default('pending');
            $table->unsignedTinyInteger('progress')->default(0);

            // Submission by employee
            $table->timestamp('submitted_at')->nullable();
            $table->text('submission_note')->nullable();
            $table->string('submission_link')->nullable();

            // Review by admin
            $table->unsignedTinyInteger('rating')->nullable(); // 1-5
            $table->text('review_note')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->index(['company_id', 'assigned_to', 'status']);
            $table->index(['assigned_to', 'due_date']);
        });

        Schema::create('work_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete(); // null = general daily update
            $table->date('date');
            $table->text('content');
            $table->unsignedTinyInteger('progress')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_updates');
        Schema::dropIfExists('tasks');
    }
};

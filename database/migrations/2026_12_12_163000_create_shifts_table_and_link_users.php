<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('shifts')) {
            Schema::create('shifts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
                $table->string('name', 120);
                $table->time('in_time');
                $table->time('out_time');
                $table->unsignedSmallInteger('grace_minutes')->default(10);
                $table->boolean('is_active')->default(true);
                $table->string('description', 255)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'is_active']);
            });
        }

        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'shift_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('shift_id')
                    ->nullable()
                    ->after('shift_type')
                    ->constrained('shifts')
                    ->nullOnDelete();
            });
        }

        // Seed default shifts for every existing company & link existing employees seamlessly
        if (Schema::hasTable('companies') && Schema::hasTable('shifts')) {
            $now = now();
            $companyIds = DB::table('companies')->pluck('id');

            foreach ($companyIds as $companyId) {
                $existingCount = DB::table('shifts')->where('company_id', $companyId)->count();
                if ($existingCount > 0) {
                    continue;
                }

                $morningId = DB::table('shifts')->insertGetId([
                    'company_id' => $companyId,
                    'name' => 'Morning Shift',
                    'in_time' => '09:00:00',
                    'out_time' => '18:00:00',
                    'grace_minutes' => 10,
                    'is_active' => true,
                    'description' => 'Default morning working hours',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $eveningId = DB::table('shifts')->insertGetId([
                    'company_id' => $companyId,
                    'name' => 'Evening Shift',
                    'in_time' => '14:00:00',
                    'out_time' => '23:00:00',
                    'grace_minutes' => 10,
                    'is_active' => true,
                    'description' => 'Default evening working hours',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $hasNightUsers = DB::table('users')
                    ->where('company_id', $companyId)
                    ->where('shift_type', 'night')
                    ->exists();

                $nightId = null;
                if ($hasNightUsers) {
                    $nightId = DB::table('shifts')->insertGetId([
                        'company_id' => $companyId,
                        'name' => 'Night Shift',
                        'in_time' => '22:00:00',
                        'out_time' => '06:00:00',
                        'grace_minutes' => 10,
                        'is_active' => true,
                        'description' => 'Default night working hours',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('users')
                    ->where('company_id', $companyId)
                    ->whereNull('shift_id')
                    ->where(function ($q) {
                        $q->where('shift_type', 'morning')
                            ->orWhereNull('shift_type')
                            ->orWhere('shift_type', '');
                    })
                    ->update(['shift_id' => $morningId]);

                DB::table('users')
                    ->where('company_id', $companyId)
                    ->whereNull('shift_id')
                    ->where('shift_type', 'evening')
                    ->update(['shift_id' => $eveningId]);

                if ($nightId) {
                    DB::table('users')
                        ->where('company_id', $companyId)
                        ->whereNull('shift_id')
                        ->where('shift_type', 'night')
                        ->update(['shift_id' => $nightId]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'shift_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('shift_id');
            });
        }

        Schema::dropIfExists('shifts');
    }
};

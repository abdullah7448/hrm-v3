<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       // 1. Users table e Tipsoi fields add
        Schema::table('users', function (Blueprint $table) {
            $table->string('tipsoi_identifier')->nullable()->unique()->after('email');
            $table->string('rfid')->nullable()->after('tipsoi_identifier');
        });

        // 2. Attendances table e Device Punch fields add
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('uid')->unique()->nullable()->after('id');
            $table->string('person_identifier')->nullable()->after('user_id');
            $table->string('device_identifier')->nullable();
            $table->string('punch_type')->nullable(); // fingerprint, face, card
            $table->timestamp('logged_time')->nullable();
            $table->timestamp('sync_time')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['tipsoi_identifier', 'rfid']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['uid', 'person_identifier', 'device_identifier', 'punch_type', 'logged_time', 'sync_time']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up()
{
    Schema::table('users', function (Blueprint $table) {
        if (!Schema::hasColumn('users', 'emp_id')) {
            $table->string('emp_id')->nullable()->after('company_id');
        }
        if (!Schema::hasColumn('users', 'photo')) {
            $table->string('photo')->nullable()->after('rfid');
        }
    });
}

    /**
     * Reverse the migrations.
     */
   public function down()
{
    Schema::table('users', function (Blueprint $table) {
        $table->dropColumn(['emp_id', 'photo']);
    });
}
};

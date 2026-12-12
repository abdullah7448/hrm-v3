<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('company_web_application')) {
            return;
        }

        // If any web_application was previously linked to multiple companies, keep only the earliest link
        $duplicateAppIds = DB::table('company_web_application')
            ->select('web_application_id')
            ->groupBy('web_application_id')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('web_application_id');

        foreach ($duplicateAppIds as $appId) {
            $keepId = DB::table('company_web_application')
                ->where('web_application_id', $appId)
                ->orderBy('id')
                ->value('id');

            if ($keepId) {
                DB::table('company_web_application')
                    ->where('web_application_id', $appId)
                    ->where('id', '!=', $keepId)
                    ->delete();
            }
        }

        Schema::table('company_web_application', function (Blueprint $table) {
            $table->unique('web_application_id', 'cwa_web_app_exclusive_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('company_web_application')) {
            return;
        }

        Schema::table('company_web_application', function (Blueprint $table) {
            $table->dropUnique('cwa_web_app_exclusive_unique');
        });
    }
};

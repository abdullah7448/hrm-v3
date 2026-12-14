<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Telegram bot, the external web-application (CRM) sync and the token API were removed.
 * Fresh installs never create these tables/columns; this cleans up databases that already have them.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('web_application_sync_logs');
        Schema::dropIfExists('company_web_application');
        Schema::dropIfExists('web_applications');
        Schema::dropIfExists('personal_access_tokens');

        foreach (['telegram_enabled', 'telegram_chat_id', 'telegram_group_invite_url'] as $column) {
            if (Schema::hasColumn('companies', $column)) {
                Schema::table('companies', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }

        if (Schema::hasColumn('users', 'telegram_id')) {
            Schema::table('users', fn (Blueprint $table) => $table->dropColumn('telegram_id'));
        }

        if (Schema::hasTable('system_settings')) {
            DB::table('system_settings')->where('key', 'like', 'telegram%')->delete();
        }
    }

    public function down(): void
    {
        // Removed features are not restored.
    }
};

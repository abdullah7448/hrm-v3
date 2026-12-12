<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Each company gets its own Telegram attendance group, so a company's
     * punches are only ever posted to that company's group.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'telegram_enabled')) {
                $table->boolean('telegram_enabled')->default(false);
            }
            if (! Schema::hasColumn('companies', 'telegram_chat_id')) {
                $table->string('telegram_chat_id', 100)->nullable()->unique();
            }
            if (! Schema::hasColumn('companies', 'telegram_group_invite_url')) {
                $table->string('telegram_group_invite_url', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            foreach (['telegram_group_invite_url', 'telegram_chat_id', 'telegram_enabled'] as $column) {
                if (Schema::hasColumn('companies', $column)) {
                    if ($column === 'telegram_chat_id') {
                        $table->dropUnique(['telegram_chat_id']);
                    }
                    $table->dropColumn($column);
                }
            }
        });
    }
};

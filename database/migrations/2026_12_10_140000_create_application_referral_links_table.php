<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('application_referral_links')) {
            Schema::create('application_referral_links', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('person_name');
                $table->string('role_label', 100)->nullable();
                $table->string('slug', 120);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'app_ref_links_company_slug_unique');
            });
        }

        Schema::table('candidates', function (Blueprint $table) {
            if (! Schema::hasColumn('candidates', 'referral_link_id')) {
                $table->foreignId('referral_link_id')
                    ->nullable()
                    ->after('company_id')
                    ->constrained('application_referral_links')
                    ->nullOnDelete();
            }
            if (! Schema::hasColumn('candidates', 'referred_by_name')) {
                $table->string('referred_by_name')->nullable()->after('referral_link_id');
            }
            if (! Schema::hasColumn('candidates', 'referred_by_slug')) {
                $table->string('referred_by_slug', 120)->nullable()->after('referred_by_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            if (Schema::hasColumn('candidates', 'referral_link_id')) {
                $table->dropConstrainedForeignId('referral_link_id');
            }
            if (Schema::hasColumn('candidates', 'referred_by_name')) {
                $table->dropColumn('referred_by_name');
            }
            if (Schema::hasColumn('candidates', 'referred_by_slug')) {
                $table->dropColumn('referred_by_slug');
            }
        });

        Schema::dropIfExists('application_referral_links');
    }
};

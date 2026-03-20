<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateSiteSettingVersionsAddDraftLocaleTenantSection extends Migration
{
    public function up()
    {
        Schema::table('site_setting_versions', function (Blueprint $table) {
            if (! Schema::hasColumn('site_setting_versions', 'is_draft')) {
                $table->boolean('is_draft')->default(true)->after('meta');
            }
            if (! Schema::hasColumn('site_setting_versions', 'locale')) {
                $table->string('locale')->nullable()->after('is_draft');
            }
            if (! Schema::hasColumn('site_setting_versions', 'tenant_id')) {
                $table->unsignedBigInteger('tenant_id')->nullable()->after('locale');
                // If you have a tenants table, add foreign key accordingly. Omit if you don't.
                // $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('set null');
            }
            if (! Schema::hasColumn('site_setting_versions', 'section')) {
                $table->string('section')->nullable()->after('tenant_id');
            }
            if (! Schema::hasColumn('site_setting_versions', 'hash')) {
                $table->string('hash', 64)->nullable()->after('note');
            }
        });
    }

    public function down()
    {
        Schema::table('site_setting_versions', function (Blueprint $table) {
            $table->dropColumn(['is_draft', 'locale', 'tenant_id', 'section', 'hash']);
        });
    }
}

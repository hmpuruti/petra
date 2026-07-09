<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Donations can be allocated to a specific project (spec 5D). Like the
 * campaign_id/fund_id columns created before those tables existed, this is a
 * plain indexed column validated at the application layer ('exists' rules) —
 * SQLite cannot add FK constraints to existing tables without a rebuild.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->unsignedBigInteger('project_id')->nullable()->after('fund_id');
            $table->index('project_id');
            $table->index('campaign_id');
            $table->index('fund_id');
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table) {
            $table->dropIndex(['project_id']);
            $table->dropIndex(['campaign_id']);
            $table->dropIndex(['fund_id']);
            $table->dropColumn('project_id');
        });
    }
};

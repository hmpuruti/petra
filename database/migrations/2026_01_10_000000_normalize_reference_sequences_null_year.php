<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Close a NULL-year race in reference_sequences. On MariaDB the unique
 * (prefix, year) index treats NULL as distinct, so two concurrent allocations
 * for an unscoped scheme (year IS NULL) can each insert a row and hand out the
 * same number. Normalising the sentinel to 0 and making `year` NOT NULL lets
 * the unique index actually enforce one row per unscoped scheme.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('reference_sequences')->whereNull('year')->update(['year' => 0]);

        Schema::table('reference_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->default(0)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('reference_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->nullable()->change();
        });
    }
};

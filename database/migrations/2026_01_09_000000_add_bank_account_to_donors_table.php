<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Donors can carry a bank account number (IBAN-length string). Nullable and
 * validated at the application layer; indexed for donor picker lookups.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('donors', function (Blueprint $table) {
            $table->string('bank_account', 34)->nullable()->after('email');
            $table->index('bank_account');
        });
    }

    public function down(): void
    {
        Schema::table('donors', function (Blueprint $table) {
            $table->dropIndex(['bank_account']);
            $table->dropColumn('bank_account');
        });
    }
};

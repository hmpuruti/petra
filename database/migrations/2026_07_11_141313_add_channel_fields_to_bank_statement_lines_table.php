<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Source-channel classification for statement lines. On M-Pesa exports the
 * sender phone only appears for M-Pesa-to-M-Pesa transfers; bank/other-network
 * money arrives via TIPS carrying an institution label and no donor phone. We
 * persist the classified channel plus the counterparty person-name and the
 * institution label separately, so an institution label can never masquerade
 * as a donor name. All three are untrusted, pattern-matched document text.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bank_statement_lines', function (Blueprint $table) {
            $table->string('source_channel', 20)->nullable()->after('extracted_phone');
            $table->string('counterparty_name')->nullable()->after('source_channel');
            $table->string('counterparty_institution')->nullable()->after('counterparty_name');
        });
    }

    public function down(): void
    {
        Schema::table('bank_statement_lines', function (Blueprint $table) {
            $table->dropColumn(['source_channel', 'counterparty_name', 'counterparty_institution']);
        });
    }
};

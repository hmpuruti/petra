<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Composite indexes targeting the measured hot paths:
 *
 *  - reconciliation_matches (bank_statement_line_id, state, confidence): the
 *    confidence-sort correlated subquery on the reconciliation index was doing a
 *    full scan per line; this lets it resolve max(confidence) via a ref lookup.
 *  - donations (status, paid_at, id): dashboard window aggregates and ledger
 *    ordering were filesorting / full-scanning.
 *  - bank_statement_lines (bank_statement_import_id, row_no) and
 *    (direction, status): import ordering and the credits/status scope.
 *
 * The unused single-column donors.bank_account index is dropped — donor search
 * is client-side, so the index is dead write-weight only.
 *
 * Index names are guarded so the migration is idempotent and driver-agnostic
 * (SQLite in tests, MariaDB at runtime).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reconciliation_matches', function (Blueprint $table) {
            if (! Schema::hasIndex('reconciliation_matches', 'recon_matches_line_state_conf_idx')) {
                $table->index(['bank_statement_line_id', 'state', 'confidence'], 'recon_matches_line_state_conf_idx');
            }
        });

        Schema::table('donations', function (Blueprint $table) {
            if (! Schema::hasIndex('donations', 'donations_status_paid_id_idx')) {
                $table->index(['status', 'paid_at', 'id'], 'donations_status_paid_id_idx');
            }
        });

        Schema::table('bank_statement_lines', function (Blueprint $table) {
            if (! Schema::hasIndex('bank_statement_lines', 'bsl_import_row_idx')) {
                $table->index(['bank_statement_import_id', 'row_no'], 'bsl_import_row_idx');
            }

            if (! Schema::hasIndex('bank_statement_lines', 'bsl_direction_status_idx')) {
                $table->index(['direction', 'status'], 'bsl_direction_status_idx');
            }
        });

        Schema::table('donors', function (Blueprint $table) {
            if (Schema::hasIndex('donors', 'donors_bank_account_index')) {
                $table->dropIndex('donors_bank_account_index');
            }
        });
    }

    public function down(): void
    {
        Schema::table('donors', function (Blueprint $table) {
            if (! Schema::hasIndex('donors', 'donors_bank_account_index')) {
                $table->index('bank_account');
            }
        });

        Schema::table('bank_statement_lines', function (Blueprint $table) {
            if (Schema::hasIndex('bank_statement_lines', 'bsl_direction_status_idx')) {
                $table->dropIndex('bsl_direction_status_idx');
            }

            // On MariaDB the composite (bank_statement_import_id, row_no) index
            // ends up backing the bank_statement_import_id foreign key, so it
            // can't be dropped until a standalone index on that column exists
            // again. Recreate the original FK index name first, then drop the
            // composite. (No-op on SQLite, which needs no FK-backing index.)
            if (Schema::hasIndex('bank_statement_lines', 'bsl_import_row_idx')) {
                if (! Schema::hasIndex('bank_statement_lines', 'bank_statement_lines_bank_statement_import_id_foreign')) {
                    $table->index('bank_statement_import_id', 'bank_statement_lines_bank_statement_import_id_foreign');
                }

                $table->dropIndex('bsl_import_row_idx');
            }
        });

        Schema::table('donations', function (Blueprint $table) {
            if (Schema::hasIndex('donations', 'donations_status_paid_id_idx')) {
                $table->dropIndex('donations_status_paid_id_idx');
            }
        });

        Schema::table('reconciliation_matches', function (Blueprint $table) {
            if (Schema::hasIndex('reconciliation_matches', 'recon_matches_line_state_conf_idx')) {
                $table->dropIndex('recon_matches_line_state_conf_idx');
            }
        });
    }
};

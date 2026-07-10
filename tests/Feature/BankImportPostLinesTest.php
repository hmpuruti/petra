<?php

namespace Tests\Feature;

use App\Enum\BankImportStatus;
use App\Enum\BankLineStatus;
use App\Enum\LineDirection;
use App\Enum\Role;
use App\Models\BankStatementImport;
use App\Models\BankStatementLine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Posting a reviewed bank statement: every unprocessed credit defaults to
 * "post" (stays in the reconciliation queue); lines the officer flipped to
 * "skip" are marked Ignored through the shared reconciliation pathway.
 */
class BankImportPostLinesTest extends TestCase
{
    use RefreshDatabase;

    protected function user(Role $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'is_super_admin' => false,
            'email_verified_at' => now(),
        ]);
    }

    protected function import(): BankStatementImport
    {
        return BankStatementImport::create([
            'bank' => 'CRDB',
            'original_filename' => 'post.pdf',
            'path' => 'bank-imports/post.pdf',
            'status' => BankImportStatus::Processed->value,
            'currency' => 'TZS',
        ]);
    }

    protected function line(BankStatementImport $import, array $attrs = []): BankStatementLine
    {
        return BankStatementLine::create([
            'bank_statement_import_id' => $import->id,
            'row_no' => 1,
            'txn_date' => now()->toDateString(),
            'direction' => LineDirection::Credit->value,
            'amount' => 100_000,
            'dedupe_hash' => sha1(uniqid()),
            'status' => BankLineStatus::Unmatched->value,
            ...$attrs,
        ]);
    }

    public function test_post_lines_ignores_only_skipped_credits_and_leaves_the_rest(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $import = $this->import();

        $keep = $this->line($import, ['row_no' => 1, 'status' => BankLineStatus::Unmatched->value]);
        $skip = $this->line($import, ['row_no' => 2, 'status' => BankLineStatus::Suggested->value]);
        $alsoKeep = $this->line($import, ['row_no' => 3, 'status' => BankLineStatus::Proposed->value]);

        $this->actingAs($finance)
            ->post(route('bank-imports.post-lines', $import), ['skip' => [$skip->id]])
            ->assertRedirect(route('bank-imports.show', $import));

        // Exactly the skipped line is Ignored, with an audit-log entry.
        $this->assertSame(BankLineStatus::Ignored, $skip->fresh()->status);
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => BankStatementLine::class,
            'subject_id' => $skip->id,
            'description' => 'line_ignored',
        ]);

        // Everything else stays untouched in the reconciliation queue.
        $this->assertSame(BankLineStatus::Unmatched, $keep->fresh()->status);
        $this->assertSame(BankLineStatus::Proposed, $alsoKeep->fresh()->status);
    }

    public function test_post_lines_rejects_non_credit_processed_or_foreign_ids(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $import = $this->import();

        $debit = $this->line($import, ['row_no' => 1, 'direction' => LineDirection::Debit->value]);
        $processed = $this->line($import, ['row_no' => 2, 'status' => BankLineStatus::Matched->value]);

        // A credit that belongs to a different import.
        $foreign = $this->line($this->import(), ['row_no' => 1]);

        foreach ([$debit->id, $processed->id, $foreign->id] as $badId) {
            $this->actingAs($finance)
                ->post(route('bank-imports.post-lines', $import), ['skip' => [$badId]])
                ->assertSessionHasErrors('skip.0');
        }

        // Nothing was mutated.
        $this->assertSame(BankLineStatus::Matched, $processed->fresh()->status);
        $this->assertSame(BankLineStatus::Unmatched, $foreign->fresh()->status);
    }

    public function test_post_lines_with_no_skips_leaves_every_credit_in_the_queue(): void
    {
        $finance = $this->user(Role::FinanceOfficer);
        $import = $this->import();

        $a = $this->line($import, ['row_no' => 1, 'status' => BankLineStatus::Unmatched->value]);
        $b = $this->line($import, ['row_no' => 2, 'status' => BankLineStatus::Suggested->value]);

        $this->actingAs($finance)
            ->post(route('bank-imports.post-lines', $import), ['skip' => []])
            ->assertRedirect(route('bank-imports.show', $import));

        $this->assertSame(BankLineStatus::Unmatched, $a->fresh()->status);
        $this->assertSame(BankLineStatus::Suggested, $b->fresh()->status);
    }

    public function test_post_lines_requires_reconcile_capability(): void
    {
        $import = $this->import();

        $this->actingAs($this->user(Role::BoardAuditor))
            ->post(route('bank-imports.post-lines', $import), ['skip' => []])
            ->assertForbidden();
    }
}

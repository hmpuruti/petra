<?php

namespace App\Models;

use App\Enum\BankLineStatus;
use App\Enum\LineDirection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BankStatementLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'bank_statement_import_id',
        'row_no',
        'txn_date',
        'value_date',
        'bank_ref',
        'narration',
        'direction',
        'amount',
        'balance',
        'extracted_reference',
        'extracted_phone',
        'dedupe_hash',
        'status',
        'duplicate_of_line_id',
        'matched_donation_id',
    ];

    protected function casts(): array
    {
        return [
            'direction' => LineDirection::class,
            'status' => BankLineStatus::class,
            'txn_date' => 'date',
            'value_date' => 'date',
            'amount' => 'decimal:2',
            'balance' => 'decimal:2',
        ];
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(BankStatementImport::class, 'bank_statement_import_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(ReconciliationMatch::class);
    }

    public function matchedDonation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'matched_donation_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_line_id');
    }

    public function scopeCredits(Builder $query): Builder
    {
        return $query->where('direction', LineDirection::Credit->value);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('status', [
            BankLineStatus::Unmatched->value,
            BankLineStatus::Suggested->value,
            BankLineStatus::Proposed->value,
        ]);
    }

    public static function hashFor(?string $bankRef, string $txnDate, string $amount, int $direction): string
    {
        return sha1(($bankRef ?? '').'|'.$txnDate.'|'.$amount.'|'.$direction);
    }
}
